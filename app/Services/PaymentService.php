<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ZarinPalGateway;
use App\Enums\ActorType;
use App\Enums\PaymentRequestStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Models\Order;
use App\Models\PaymentReconciliationEvent;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    /** Toman stored in the database; ZarinPal takes Rials. */
    public const TOMAN_TO_RIAL = 10;

    public function __construct(
        private readonly ZarinPalGateway $gateway,
        private readonly OrderService $orders,
    ) {}

    /**
     * Start a payment: create the transaction, ask ZarinPal for an authority,
     * and return the transaction. The caller redirects the customer to
     * $gateway->startPayUrl($transaction->authority).
     */
    public function startPayment(Order $order, string $callbackUrl): PaymentTransaction
    {
        $transaction = PaymentTransaction::create([
            'order_id' => $order->id,
            'gateway' => 'zarinpal',
            'request_status' => PaymentRequestStatus::Created,
            'payment_status' => PaymentStatus::Pending,
            'amount' => $order->payable_amount,
        ]);

        $order->update(['payment_status' => PaymentStatus::Pending]);

        try {
            $result = $this->gateway->requestPayment(
                $this->toRials($order->payable_amount),
                'پرداخت سفارش '.$order->order_number,
                $callbackUrl,
                ['order_id' => (string) $order->id],
            );
        } catch (RuntimeException $e) {
            $transaction->update(['request_status' => PaymentRequestStatus::Rejected]);
            $this->orders->markPaymentFailed($order);

            throw $e;
        }

        $transaction->update([
            'authority' => $result['authority'],
            'request_status' => PaymentRequestStatus::AuthorityReceived,
        ]);

        return $transaction->refresh();
    }

    /**
     * Handle the ZarinPal callback (Authority + Status).
     *
     * @return array{ok: bool, order: ?Order, reason: string}
     */
    public function handleCallback(string $authority, string $status): array
    {
        $transaction = PaymentTransaction::query()
            ->where('authority', $authority)
            ->first();

        if ($transaction === null) {
            return ['ok' => false, 'order' => null, 'reason' => 'تراکنشی با این Authority پیدا نشد.'];
        }

        $order = $transaction->order;

        if ($status !== 'OK') {
            $this->orders->markPaymentFailed($order);
            $transaction->update(['payment_status' => PaymentStatus::Failed]);

            return ['ok' => false, 'order' => $order, 'reason' => 'پرداخت لغو یا ناموفق شد.'];
        }

        if ($order->isPaid()) {
            // Refresh of the return page / double callback: already paid, no second effect.
            return ['ok' => true, 'order' => $order, 'reason' => 'قبلاً پرداخت شده بود.'];
        }

        try {
            $result = $this->gateway->verifyPayment($authority, $this->toRials($order->payable_amount));
        } catch (RuntimeException $e) {
            $transaction->update(['request_status' => PaymentRequestStatus::Unknown]);
            $this->flagReconciliation($order, $transaction, 'verify_failed', 'خطا در تماس verify زرین‌پال: '.$e->getMessage());

            return ['ok' => false, 'order' => $order, 'reason' => 'تایید پرداخت با خطا روبه‌رو شد؛ نیازمند پیگیری است.'];
        }

        $code = $result['code'];

        if ($code === 100 || $code === 101) {
            // 101 = already verified once: idempotent success, no double effects.
            $this->orders->markPaid($order);

            $transaction->update([
                'payment_status' => PaymentStatus::Successful,
                'ref_id' => $result['ref_id'] ?? $transaction->ref_id,
                'verified_at' => now(),
            ]);

            return ['ok' => true, 'order' => $order, 'reason' => $code === 101 ? 'پرداخت قبلاً تایید شده بود.' : 'پرداخت تایید شد.'];
        }

        $transaction->update(['payment_status' => PaymentStatus::Failed]);
        $this->orders->markPaymentFailed($order);

        return ['ok' => false, 'order' => $order, 'reason' => 'زرین‌پال پرداخت را تایید نکرد (کد '.$code.').'];
    }

    public function toRials(int $toman): int
    {
        return $toman * self::TOMAN_TO_RIAL;
    }

    private function flagReconciliation(
        Order $order,
        PaymentTransaction $transaction,
        string $eventType,
        string $reason,
    ): void {
        DB::transaction(function () use ($order, $transaction, $eventType, $reason): void {
            PaymentReconciliationEvent::create([
                'order_id' => $order->id,
                'payment_transaction_id' => $transaction->id,
                'event_type' => $eventType,
                'reason' => $reason,
                'decision' => null,
                'actor_type' => ActorType::System,
                'admin_user_id' => null,
            ]);

            $order->update([
                'reconciliation_status' => ReconciliationStatus::Required,
                'reconciliation_note' => $reason,
            ]);
        });
    }
}

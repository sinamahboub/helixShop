<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ZarinPalGateway;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly ZarinPalGateway $gateway,
    ) {}

    /**
     * ZarinPal returns the customer here with Authority + Status.
     * The route is public: the customer may or may not be logged in at
     * this point. Nothing from the query string is trusted — the
     * transaction is looked up by authority and the amount comes from
     * the stored order; verify is what decides success.
     */
    public function callback(Request $request): RedirectResponse
    {
        $authority = $request->query('Authority');
        $status = $request->query('Status');

        if (! is_string($authority) || $authority === '' || ! is_string($status) || $status === '') {
            return redirect()->route('cart.index')
                ->withErrors(['payment' => 'بازگشت از درگاه معتبر نیست.']);
        }

        $result = $this->payments->handleCallback($authority, $status);

        if ($result['order'] === null) {
            return redirect()->route('cart.index')
                ->withErrors(['payment' => $result['reason']]);
        }

        return redirect()->route('orders.show', $result['order'])
            ->with($result['ok'] ? 'success' : 'error', $result['reason']);
    }

    /**
     * Start (or restart) the gateway payment for an order that is still
     * awaiting payment — e.g. after a gateway outage or a cancelled
     * attempt. A paid, cancelled or expired order never re-enters payment.
     */
    public function retry(Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order);
        }

        if ($order->order_status === OrderStatus::Cancelled || $order->isReservationExpired()) {
            return back()->withErrors(['payment' => 'مهلت پرداخت این سفارش تمام شده است؛ سفارش تازه بسازید.']);
        }

        try {
            $transaction = $this->payments->startPayment($order, route('payment.callback'));
        } catch (RuntimeException) {
            return back()->withErrors(['payment' => 'ارتباط با درگاه برقرار نشد؛ لطفاً دوباره تلاش کنید.']);
        }

        return redirect()->away($this->gateway->startPayUrl((string) $transaction->authority));
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CouponUsageStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public const RESERVATION_MINUTES = 15;

    public function __construct(
        private readonly CouponService $coupons,
        private readonly AccessService $access,
    ) {}

    /**
     * Create an order from cart rows. Prices are re-read from the database;
     * nothing from the client is trusted. Inventory is reserved for 15 minutes.
     *
     * @param  array<int, array{product: Product, quantity: int}>  $cartRows
     */
    public function createFromCart(
        array $cartRows,
        array $customer,
        ?Coupon $coupon = null,
        ?User $user = null,
    ): Order {
        if ($cartRows === []) {
            throw new \InvalidArgumentException('Cart is empty.');
        }

        return DB::transaction(function () use ($cartRows, $customer, $coupon, $user): Order {
            $subtotal = 0;
            $items = [];

            foreach ($cartRows as $row) {
                $product = Product::query()->lockForUpdate()->findOrFail($row['product']->id);

                if (! $product->is_active) {
                    throw new \InvalidArgumentException("Product {$product->id} is not active.");
                }

                if ($user !== null && $this->access->hasAccess($user, $product)) {
                    throw new \InvalidArgumentException("Product {$product->id} is already owned.");
                }

                $this->assertCapacity($product, (int) $row['quantity']);

                $lineTotal = $product->price * (int) $row['quantity'];
                $subtotal += $lineTotal;

                $items[] = [
                    'product' => $product,
                    'quantity' => (int) $row['quantity'],
                    'unit_price' => $product->price,
                    'total_price' => $lineTotal,
                ];
            }

            $discount = 0;

            if ($coupon !== null) {
                $check = $this->coupons->validate($coupon, $subtotal, $user);

                if (! $check['valid']) {
                    throw new \InvalidArgumentException($check['error'] ?? 'Coupon is not valid.');
                }

                $discount = $this->coupons->calculateDiscount($coupon, $subtotal);
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user?->id,
                'user_name' => $customer['name'],
                'user_email' => $customer['email'] ?? null,
                'user_mobile' => $customer['mobile'],
                'address' => $customer['address'] ?? null,
                'notes' => $customer['notes'] ?? null,
                'total_amount' => $subtotal,
                'payable_amount' => $subtotal - $discount,
                'discount_amount' => $discount,
                'coupon_id' => $coupon?->id,
                'order_status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'inventory_status' => InventoryStatus::Reserved,
                'inventory_reserved_until' => now()->addMinutes(self::RESERVATION_MINUTES),
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_title' => $item['product']->title,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            }

            if ($coupon !== null && $discount > 0) {
                $this->coupons->reserve($coupon, $order, $user, $discount);
            }

            $this->logStatus($order, null, OrderStatus::Pending->value, 'سفارش ساخته شد؛ موجودی ۱۵ دقیقه رزرو شد.');

            return $order->refresh();
        });
    }

    /**
     * Mark an order paid. Only an order still awaiting payment transitions;
     * calling it twice (e.g. ZarinPal code 101) has no second effect.
     */
    public function markPaid(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $updated = Order::query()
                ->where('id', $order->id)
                ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Pending])
                ->update([
                    'payment_status' => PaymentStatus::Successful,
                    'order_status' => OrderStatus::Processing,
                    'inventory_status' => InventoryStatus::Committed,
                    'paid_at' => now(),
                ]);

            if ($updated === 0) {
                return false;
            }

            $fresh = $order->refresh();

            $this->logStatus($fresh, OrderStatus::Pending->value, OrderStatus::Processing->value, 'پرداخت تایید شد.');

            $usage = $fresh->couponUsages()->where('status', CouponUsageStatus::Reserved)->first();

            if ($usage instanceof CouponUsage) {
                $this->coupons->consume($usage);
            }

            $this->access->grantEnrollments($fresh);

            return true;
        });
    }

    public function markPaymentFailed(Order $order): void
    {
        Order::query()
            ->where('id', $order->id)
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Pending])
            ->update(['payment_status' => PaymentStatus::Failed]);
    }

    public function cancel(Order $order, ?User $admin = null): void
    {
        DB::transaction(function () use ($order, $admin): void {
            $fresh = $order->refresh();

            if ($fresh->order_status === OrderStatus::Cancelled) {
                return;
            }

            $previousStatus = $fresh->order_status;

            $fresh->update([
                'order_status' => OrderStatus::Cancelled,
                'payment_status' => $fresh->isPaid() ? $fresh->payment_status : PaymentStatus::Cancelled,
                'inventory_status' => InventoryStatus::Released,
                'inventory_released_at' => now(),
            ]);

            $usage = $fresh->couponUsages()->where('status', CouponUsageStatus::Reserved)->first();

            if ($usage instanceof CouponUsage) {
                $this->coupons->release($usage);
            }

            $this->logStatus(
                $fresh,
                $previousStatus->value,
                OrderStatus::Cancelled->value,
                'سفارش لغو شد.',
                $admin,
            );
        });
    }

    /**
     * Release reservations whose 15 minutes expired without payment.
     * Returns how many orders were released.
     */
    public function releaseExpiredReservations(): int
    {
        $expired = Order::query()
            ->where('inventory_status', InventoryStatus::Reserved)
            ->where('inventory_reserved_until', '<', now())
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Pending])
            ->get();

        foreach ($expired as $order) {
            DB::transaction(function () use ($order): void {
                $order->update([
                    'order_status' => OrderStatus::Cancelled,
                    'inventory_status' => InventoryStatus::Released,
                    'inventory_released_at' => now(),
                ]);

                $usage = $order->couponUsages()->where('status', CouponUsageStatus::Reserved)->first();

                if ($usage instanceof CouponUsage) {
                    $this->coupons->release($usage);
                }

                $this->logStatus($order, OrderStatus::Pending->value, OrderStatus::Cancelled->value, 'رزرو ۱۵ دقیقه‌ای منقضی شد.');
            });
        }

        return $expired->count();
    }

    private function assertCapacity(Product $product, int $quantity): void
    {
        if ($product->capacity === null) {
            return;
        }

        $sold = $product->enrollments()->where('status', EnrollmentStatus::Active)->count();

        if ($sold + $quantity > $product->capacity) {
            throw new \InvalidArgumentException("Product {$product->id} has no remaining capacity.");
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'HS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    private function logStatus(Order $order, ?string $from, string $to, string $note, ?User $admin = null): void
    {
        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'actor_type' => $admin !== null ? \App\Enums\ActorType::Admin : \App\Enums\ActorType::System,
            'admin_user_id' => $admin?->id,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ZarinPalGateway;
use App\Http\Requests\CheckoutRequest;
use App\Models\Coupon;
use App\Models\User;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CouponService $coupons,
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
        private readonly ZarinPalGateway $gateway,
    ) {}

    public function create(): Response|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')
                ->withErrors(['cart' => 'سبد خرید خالی است.']);
        }

        $user = auth()->user();
        $coupon = $this->resolveCoupon($user);
        $subtotal = $this->cart->subtotal();
        $discount = $coupon !== null
            ? $this->coupons->calculateDiscount($coupon, $subtotal)
            : 0;

        return Inertia::render('Checkout/Index', [
            'items' => $this->cart->items()->map(fn (array $row) => [
                'product_id' => $row['product']->id,
                'title' => $row['product']->title,
                'unit_price' => $row['unit_price'],
                'quantity' => $row['quantity'],
                'total' => $row['total'],
            ])->values()->all(),
            'subtotal' => $subtotal,
            'coupon' => $coupon !== null ? ['code' => $coupon->code] : null,
            'discount' => $discount,
            'payable' => $subtotal - $discount,
            'customer' => [
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
            ],
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')
                ->withErrors(['cart' => 'سبد خرید خالی است.']);
        }

        $user = $request->user();
        // Keep the session code before resolveCoupon(): it clears an
        // invalid code from the session, so reading it afterwards would
        // hide the "coupon no longer valid" error (dead branch).
        $couponCode = $this->cart->couponCode();
        $coupon = $this->resolveCoupon($user);

        if ($couponCode !== null && $coupon === null) {
            return back()->withErrors(['coupon' => 'کوپن دیگر معتبر نیست.'])->withInput();
        }

        $validated = $request->validated();

        try {
            $order = $this->orders->createFromCart(
                $this->cart->items()->map(fn (array $row) => [
                    'product' => $row['product'],
                    'quantity' => $row['quantity'],
                ])->values()->all(),
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                    'mobile' => $validated['mobile'],
                    'address' => $validated['address'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ],
                $coupon,
                $user,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['checkout' => $e->getMessage()])->withInput();
        }

        $this->cart->clear();

        // A fully discounted order (payable 0) never reaches the gateway:
        // there is nothing to charge, so it is marked paid directly.
        if ($order->payable_amount <= 0) {
            $this->orders->markPaid($order);

            return redirect()->route('orders.show', $order)
                ->with('success', 'سفارش ثبت شد؛ پرداخت لازم نبود.');
        }

        try {
            $transaction = $this->payments->startPayment($order, route('payment.callback'));
        } catch (RuntimeException) {
            // The order stays pending with its 15-minute reservation, so
            // the customer can retry from the order page.
            return redirect()->route('orders.show', $order)
                ->withErrors(['payment' => 'ارتباط با درگاه برقرار نشد؛ لطفاً دوباره تلاش کنید.']);
        }

        return redirect()->away($this->gateway->startPayUrl((string) $transaction->authority));
    }

    /**
     * The coupon code stored in the session, re-validated against the
     * current cart. An invalid code is dropped instead of trusted.
     */
    private function resolveCoupon(?User $user): ?Coupon
    {
        $code = $this->cart->couponCode();

        if ($code === null) {
            return null;
        }

        $coupon = $this->coupons->findByCode($code);

        if ($coupon === null) {
            $this->cart->clearCouponCode();

            return null;
        }

        $check = $this->coupons->validate($coupon, $this->cart->subtotal(), $user);

        if (! $check['valid']) {
            $this->cart->clearCouponCode();

            return null;
        }

        return $coupon;
    }
}

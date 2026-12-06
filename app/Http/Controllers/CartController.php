<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ApplyCouponRequest;
use App\Http\Requests\CartAddRequest;
use App\Http\Requests\CartUpdateRequest;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Services\AccessService;
use App\Services\CartService;
use App\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CouponService $coupons,
        private readonly AccessService $access,
    ) {}

    public function index(): Response
    {
        $rows = $this->cart->items();
        $user = Auth::user();
        $coupon = $this->resolveCoupon($user);
        $subtotal = $this->cart->subtotal();
        $discount = $coupon !== null
            ? $this->coupons->calculateDiscount($coupon, $subtotal)
            : 0;

        return Inertia::render('Cart/Index', [
            'items' => $rows->map(fn (array $row) => [
                'product_id' => $row['product']->id,
                'title' => $row['product']->title,
                'slug' => $row['product']->slug,
                'unit_price' => $row['unit_price'],
                'quantity' => $row['quantity'],
                'total' => $row['total'],
            ])->values()->all(),
            'subtotal' => $subtotal,
            'coupon' => $coupon !== null ? ['code' => $coupon->code] : null,
            'discount' => $discount,
            'payable' => $subtotal - $discount,
        ]);
    }

    public function store(CartAddRequest $request): RedirectResponse
    {
        $product = Product::query()->findOrFail((int) $request->validated()['product_id']);
        $user = Auth::user();

        if ($user !== null && $this->access->hasAccess($user, $product)) {
            return back()->withErrors(['cart' => 'شما این دوره را قبلاً خریده‌اید.']);
        }

        try {
            $this->cart->add($product, (int) ($request->validated()['quantity'] ?? 1));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        return back()->with('success', 'به سبد خرید اضافه شد.');
    }

    public function update(CartUpdateRequest $request, Product $product): RedirectResponse
    {
        $this->cart->updateQuantity($product, (int) $request->validated()['quantity']);

        return back();
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->cart->remove($product);

        return back();
    }

    public function applyCoupon(ApplyCouponRequest $request): RedirectResponse
    {
        $code = (string) $request->validated()['code'];
        $coupon = $this->coupons->findByCode($code);
        $user = Auth::user();

        if ($coupon === null) {
            return back()->withErrors(['coupon' => 'کوپن پیدا نشد.']);
        }

        $check = $this->coupons->validate($coupon, $this->cart->subtotal(), $user);

        if (! $check['valid']) {
            return back()->withErrors(['coupon' => $check['error'] ?? 'کوپن معتبر نیست.']);
        }

        $this->cart->setCouponCode($coupon->code);

        return back()->with('success', 'کوپن اعمال شد.');
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->clearCouponCode();

        return back();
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

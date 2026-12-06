<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Coupon::class);

        $coupons = Coupon::query()
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Coupon $coupon): array => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'type' => $coupon->type->value,
                'value' => $coupon->value,
                'min_order_amount' => $coupon->min_order_amount,
                'max_discount_amount' => $coupon->max_discount_amount,
                'usage_limit' => $coupon->usage_limit,
                'used_count' => $coupon->used_count,
                'per_user_limit_mode' => $coupon->per_user_limit_mode->value,
                'per_user_limit_value' => $coupon->per_user_limit_value,
                'valid_from' => $coupon->valid_from?->toISOString(),
                'valid_until' => $coupon->valid_until?->toISOString(),
                'is_active' => $coupon->is_active,
                'created_at' => $coupon->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/Coupons/Index', [
            'coupons' => $coupons,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Coupon::class);

        return Inertia::render('Admin/Coupons/Form', [
            'coupon' => null,
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        Gate::authorize('create', Coupon::class);

        $coupon = Coupon::create($request->validated());

        return redirect()->route('admin.coupons.index')
            ->with('success', 'کوپن «'.$coupon->code.'» ساخته شد.');
    }

    public function edit(Coupon $coupon): Response
    {
        Gate::authorize('update', $coupon);

        return Inertia::render('Admin/Coupons/Form', [
            'coupon' => $coupon,
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        Gate::authorize('update', $coupon);

        $coupon->update($request->validated());

        return redirect()->route('admin.coupons.index')
            ->with('success', 'کوپن «'.$coupon->code.'» به‌روز شد.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        Gate::authorize('delete', $coupon);

        if ($coupon->used_count > 0 || $coupon->orders()->exists()) {
            return back()->with('error', 'این کوپن استفاده شده است و نمی‌توان آن را حذف کرد.');
        }

        $coupon->delete();

        return redirect()->route('admin.coupons.index')
            ->with('success', 'کوپن حذف شد.');
    }
}

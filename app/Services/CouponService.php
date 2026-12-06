<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CouponType;
use App\Enums\CouponUsageStatus;
use App\Enums\PerUserLimitMode;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CouponService
{
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::query()->where('code', $code)->first();
    }

    /**
     * @return array{valid: bool, error: ?string}
     */
    public function validate(Coupon $coupon, int $subtotal, ?User $user = null): array
    {
        if (! $coupon->is_active) {
            return ['valid' => false, 'error' => 'کوپن غیرفعال است.'];
        }

        if (! $coupon->isWithinValidityWindow()) {
            return ['valid' => false, 'error' => 'کوپن خارج از بازه اعتبار است.'];
        }

        if ($subtotal < $coupon->min_order_amount) {
            return ['valid' => false, 'error' => 'مبلغ سبد به حداقل مبلغ کوپن نمی‌رسد.'];
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return ['valid' => false, 'error' => 'سقف مصرف کوپن تمام شده است.'];
        }

        if ($user !== null && ! $this->isWithinPerUserLimit($coupon, $user)) {
            return ['valid' => false, 'error' => 'سقف مصرف این کوپن برای شما تمام شده است.'];
        }

        return ['valid' => true, 'error' => null];
    }

    public function isWithinPerUserLimit(Coupon $coupon, User $user): bool
    {
        $mode = $coupon->per_user_limit_mode;

        if ($mode === PerUserLimitMode::None) {
            return true;
        }

        $limit = $mode === PerUserLimitMode::Once
            ? 1
            : (int) $coupon->per_user_limit_value;

        $used = CouponUsage::query()
            ->where('coupon_id', $coupon->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [CouponUsageStatus::Reserved, CouponUsageStatus::Consumed])
            ->count();

        return $used < $limit;
    }

    /** Discount in Toman; never more than the subtotal, never negative. */
    public function calculateDiscount(Coupon $coupon, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        $discount = $coupon->type === CouponType::Percent
            ? (int) floor($subtotal * $coupon->value / 100)
            : (int) $coupon->value;

        if ($coupon->type === CouponType::Percent && $coupon->max_discount_amount !== null) {
            $discount = min($discount, $coupon->max_discount_amount);
        }

        return max(0, min($discount, $subtotal));
    }

    public function reserve(Coupon $coupon, Order $order, ?User $user, int $discount): CouponUsage
    {
        return CouponUsage::create([
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'user_id' => $user?->id,
            'discount_amount' => $discount,
            'status' => CouponUsageStatus::Reserved,
        ]);
    }

    /** Only a reserved usage can be consumed; returns false if it already moved on. */
    public function consume(CouponUsage $usage): bool
    {
        return DB::transaction(function () use ($usage): bool {
            $updated = CouponUsage::query()
                ->where('id', $usage->id)
                ->where('status', CouponUsageStatus::Reserved)
                ->update([
                    'status' => CouponUsageStatus::Consumed,
                    'counted_at' => now(),
                ]);

            if ($updated === 0) {
                return false;
            }

            Coupon::query()->where('id', $usage->coupon_id)->increment('used_count');

            return true;
        });
    }

    /** Only a reserved usage can be released; returns false if it already moved on. */
    public function release(CouponUsage $usage): bool
    {
        $updated = CouponUsage::query()
            ->where('id', $usage->id)
            ->where('status', CouponUsageStatus::Reserved)
            ->update(['status' => CouponUsageStatus::Released]);

        return $updated > 0;
    }
}

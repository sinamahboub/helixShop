<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CouponUsageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponUsage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'coupon_id',
        'order_id',
        'user_id',
        'discount_amount',
        'status',
        'counted_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'integer',
            'status' => CouponUsageStatus::class,
            'counted_at' => 'datetime',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeConsumed(Builder $query): Builder
    {
        return $query->where('status', CouponUsageStatus::Consumed);
    }

    public function scopeReserved(Builder $query): Builder
    {
        return $query->where('status', CouponUsageStatus::Reserved);
    }
}

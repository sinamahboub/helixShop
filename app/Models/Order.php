<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'user_name',
        'user_email',
        'user_mobile',
        'address',
        'notes',
        'total_amount',
        'payable_amount',
        'discount_amount',
        'coupon_id',
        'order_status',
        'payment_status',
        'inventory_status',
        'inventory_reserved_until',
        'inventory_released_at',
        'paid_at',
        'reconciliation_status',
        'reconciliation_note',
        'reconciled_at',
        'reconciled_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'payable_amount' => 'integer',
            'discount_amount' => 'integer',
            'order_status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'inventory_status' => InventoryStatus::class,
            'inventory_reserved_until' => 'datetime',
            'inventory_released_at' => 'datetime',
            'paid_at' => 'datetime',
            'reconciliation_status' => ReconciliationStatus::class,
            'reconciled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function reconciliationEvents(): HasMany
    {
        return $this->hasMany(PaymentReconciliationEvent::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function reconciledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by_user_id');
    }

    public function scopeAwaitingPayment(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->where('payment_status', PaymentStatus::Pending)
                ->orWhere('payment_status', PaymentStatus::Unpaid);
        });
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Successful;
    }

    public function isReservationExpired(): bool
    {
        return $this->inventory_status === InventoryStatus::Reserved
            && $this->inventory_reserved_until !== null
            && now()->gt($this->inventory_reserved_until);
    }
}

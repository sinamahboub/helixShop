<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentRequestStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'order_id',
        'gateway',
        'request_status',
        'payment_status',
        'authority',
        'amount',
        'ref_id',
        'verified_at',
        'canonical_order_id',
    ];

    protected function casts(): array
    {
        return [
            'request_status' => PaymentRequestStatus::class,
            'payment_status' => PaymentStatus::class,
            'amount' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function canonicalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'canonical_order_id');
    }

    public function reconciliationEvents(): HasMany
    {
        return $this->hasMany(PaymentReconciliationEvent::class);
    }

    public function isVerified(): bool
    {
        return $this->payment_status === PaymentStatus::Successful
            && $this->verified_at !== null;
    }
}

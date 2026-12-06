<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActorType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReconciliationEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'payment_transaction_id',
        'event_type',
        'reason',
        'decision',
        'actor_type',
        'admin_user_id',
    ];

    protected function casts(): array
    {
        return [
            'actor_type' => ActorType::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}

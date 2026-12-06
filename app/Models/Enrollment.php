<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    public const MAX_DOWNLOADS = 5;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'product_id',
        'order_id',
        'order_item_id',
        'status',
        'granted_at',
        'expires_at',
        'revoked_at',
        'revoked_reason',
        'download_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'download_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function downloadTokens(): HasMany
    {
        return $this->hasMany(DownloadToken::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EnrollmentStatus::Active);
    }

    public function isActive(): bool
    {
        if ($this->status !== EnrollmentStatus::Active) {
            return false;
        }

        return $this->expires_at === null || now()->lte($this->expires_at);
    }

    public function remainingDownloads(): int
    {
        return max(0, self::MAX_DOWNLOADS - $this->download_count);
    }

    public function canDownload(): bool
    {
        return $this->isActive() && $this->remainingDownloads() > 0;
    }
}

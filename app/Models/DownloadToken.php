<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DownloadScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadToken extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'enrollment_id',
        'token_hash',
        'scope',
        'lesson_id',
        'expires_at',
        'max_downloads',
        'download_count',
        'revoked_at',
        'last_used_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'scope' => DownloadScope::class,
            'expires_at' => 'datetime',
            'max_downloads' => 'integer',
            'download_count' => 'integer',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CourseLesson::class, 'lesson_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->gt($this->expires_at);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function remainingDownloads(): int
    {
        return max(0, $this->max_downloads - $this->download_count);
    }

    public function canUse(): bool
    {
        return ! $this->isExpired()
            && ! $this->isRevoked()
            && $this->remainingDownloads() > 0
            && $this->enrollment->isActive();
    }
}

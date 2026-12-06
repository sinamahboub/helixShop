<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ActorType;
use App\Enums\DownloadScope;
use App\Enums\EnrollmentStatus;
use App\Models\CourseLesson;
use App\Models\DownloadToken;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccessService
{
    public function hasAccess(User $user, Product $product): bool
    {
        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('status', EnrollmentStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    /**
     * Grant one enrollment per order item. A product the user already owns
     * is skipped instead of duplicated (rebuy is blocked upstream).
     */
    public function grantEnrollments(Order $order): void
    {
        $user = $order->user;

        if ($user === null) {
            return;
        }

        DB::transaction(function () use ($order, $user): void {
            foreach ($order->items as $item) {
                if ($this->hasAccess($user, $item->product)) {
                    continue;
                }

                $product = $item->product;

                Enrollment::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'order_item_id' => $item->id,
                    'status' => EnrollmentStatus::Active,
                    'granted_at' => now(),
                    'expires_at' => $product->access_duration_days !== null
                        ? now()->addDays($product->access_duration_days)
                        : null,
                    'download_count' => 0,
                ]);
            }
        });
    }

    /**
     * Create a single-use download token. The raw token is returned once;
     * only its hash is stored.
     *
     * @return array{token: string, download_token: DownloadToken}
     */
    public function createDownloadToken(
        Enrollment $enrollment,
        DownloadScope $scope,
        ?CourseLesson $lesson = null,
        int $ttlMinutes = 60,
    ): array {
        $rawToken = Str::random(48);

        $downloadToken = DownloadToken::create([
            'enrollment_id' => $enrollment->id,
            'token_hash' => hash('sha256', $rawToken),
            'scope' => $scope,
            'lesson_id' => $lesson?->id,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'max_downloads' => 1,
            'download_count' => 0,
        ]);

        return ['token' => $rawToken, 'download_token' => $downloadToken];
    }

    /**
     * Atomically consume one download. Returns false when the token or the
     * enrollment can no longer be used; nothing is incremented then.
     */
    public function consumeDownload(DownloadToken $token): bool
    {
        return DB::transaction(function () use ($token): bool {
            $lockedToken = DownloadToken::query()->lockForUpdate()->find($token->id);

            if ($lockedToken === null || ! $lockedToken->canUse()) {
                return false;
            }

            $enrollment = Enrollment::query()->lockForUpdate()->find($lockedToken->enrollment_id);

            if ($enrollment === null || ! $enrollment->canDownload()) {
                return false;
            }

            $lockedToken->increment('download_count');
            $lockedToken->update(['last_used_at' => now()]);
            $enrollment->increment('download_count');

            return true;
        });
    }

    public function revokeEnrollment(Enrollment $enrollment, string $reason, ?User $admin = null): void
    {
        $enrollment->update([
            'status' => EnrollmentStatus::Revoked,
            'revoked_at' => now(),
            'revoked_reason' => $reason,
        ]);
    }
}

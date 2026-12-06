<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AdminAuditLog;
use App\Models\LoginAttempt;
use App\Models\RegisterAttempt;
use App\Models\RememberToken;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Authentication: registration, login with throttling, email
 * verification, remember-me via the remember_tokens table, and
 * admin role changes with an audit log.
 *
 * Throttling uses the live-schema attempt tables (login_attempts,
 * register_attempts), not the cache limiter, so the counts survive
 * restarts and are visible in the database.
 *
 * Remember-me does NOT use Laravel's built-in remember cookie: the
 * users table has no remember_token column by design (task 76) and
 * remember tokens live in remember_tokens instead. Only the sha256
 * hash of a token is stored; the raw token only travels in the
 * cookie and is rotated on every use.
 */
class AuthService
{
    public const LOGIN_MAX_ATTEMPTS = 5;

    public const LOGIN_WINDOW_MINUTES = 15;

    public const REGISTER_MAX_PER_IP_PER_HOUR = 10;

    public const REGISTER_MAX_PER_EMAIL_PER_HOUR = 5;

    public const REMEMBER_DAYS = 30;

    public const REMEMBER_COOKIE = 'helix_remember';

    /**
     * Register a customer. Role is always forced to customer here:
     * RegisterRequest never carries a role and mass assignment from
     * request input must never be able to escalate it.
     *
     * @param  array{name: string, email: string, password: string, mobile?: string|null}  $data
     */
    public function register(array $data, string $ip): User
    {
        $this->assertRegisterAllowed($data['email'], $ip);

        $user = DB::transaction(function () use ($data): User {
            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Customer,
                'mobile' => $data['mobile'] ?? null,
            ]);
        });

        $this->recordRegisterAttempt($data['email'], $ip);
        $this->sendVerification($user);

        return $user;
    }

    /**
     * @return array{user: User|null, remember_token: string|null}
     */
    public function attemptLogin(string $email, string $password, string $ip, bool $remember): array
    {
        if ($this->isLoginBlocked($email, $ip)) {
            throw ValidationException::withMessages([
                'email' => 'تلاش‌های ورود بیش از حد مجاز است. لطفاً ۱۵ دقیقه دیگر دوباره تلاش کنید.',
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password])) {
            $this->recordFailedLogin($email, $ip);

            return ['user' => null, 'remember_token' => null];
        }

        /** @var User $user */
        $user = Auth::user();

        $this->clearLoginAttempts($email, $ip);

        return [
            'user' => $user,
            'remember_token' => $remember ? $this->issueRememberToken($user) : null,
        ];
    }

    public function isLoginBlocked(string $email, string $ip): bool
    {
        $row = LoginAttempt::query()
            ->where('email', $email)
            ->where('ip', $ip)
            ->first();

        return $row !== null
            && $row->attempts >= self::LOGIN_MAX_ATTEMPTS
            && $row->last_attempt_at !== null
            && $row->last_attempt_at->gt(now()->subMinutes(self::LOGIN_WINDOW_MINUTES));
    }

    public function recordFailedLogin(string $email, string $ip): void
    {
        DB::transaction(function () use ($email, $ip): void {
            $row = LoginAttempt::query()
                ->where('email', $email)
                ->where('ip', $ip)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                LoginAttempt::create([
                    'email' => $email,
                    'ip' => $ip,
                    'attempts' => 1,
                    'last_attempt_at' => now(),
                ]);

                return;
            }

            // A stale window starts a fresh count instead of piling up.
            $attempts = $row->last_attempt_at !== null
                && $row->last_attempt_at->gt(now()->subMinutes(self::LOGIN_WINDOW_MINUTES))
                ? $row->attempts + 1
                : 1;

            $row->update(['attempts' => $attempts, 'last_attempt_at' => now()]);
        });
    }

    public function clearLoginAttempts(string $email, string $ip): void
    {
        LoginAttempt::query()
            ->where('email', $email)
            ->where('ip', $ip)
            ->delete();
    }

    public function sendVerification(User $user): void
    {
        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }
    }

    /**
     * Verify the signed-URL hash for the user. Returns false when the
     * hash does not match or the email is already verified.
     */
    public function verifyEmail(User $user, string $hash): bool
    {
        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return false;
        }

        if ($user->hasVerifiedEmail()) {
            return false;
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));

            return true;
        }

        return false;
    }

    /**
     * Issue a remember token and return the cookie value
     * ("{id}:{plain-token}"). The plain token is never stored.
     */
    public function issueRememberToken(User $user): string
    {
        $plain = Str::random(60);

        $token = RememberToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays(self::REMEMBER_DAYS),
        ]);

        return $token->id.':'.$plain;
    }

    /**
     * Log a user in from a remember cookie value. On success the
     * token is rotated and the new cookie value is returned.
     *
     * @return array{user: User, remember_token: string}|null
     */
    public function loginFromRememberCookie(string $cookieValue): ?array
    {
        $parts = explode(':', $cookieValue, 2);

        if (count($parts) !== 2 || ! ctype_digit($parts[0]) || $parts[1] === '') {
            return null;
        }

        $token = RememberToken::query()->find((int) $parts[0]);

        if ($token === null
            || ! hash_equals($token->token_hash, hash('sha256', $parts[1]))
            || ! $token->isValid()
        ) {
            return null;
        }

        $user = $token->user;

        if ($user === null) {
            return null;
        }

        // Rotate on every use: a stolen cookie value stops working
        // after the legitimate user comes back.
        $plain = Str::random(60);

        $token->update([
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays(self::REMEMBER_DAYS),
            'last_used_at' => now(),
        ]);

        Auth::login($user);

        return ['user' => $user, 'remember_token' => $token->id.':'.$plain];
    }

    public function revokeRememberToken(?string $cookieValue): void
    {
        if ($cookieValue === null) {
            return;
        }

        $parts = explode(':', $cookieValue, 2);

        if (count($parts) !== 2 || ! ctype_digit($parts[0])) {
            return;
        }

        RememberToken::query()
            ->where('id', (int) $parts[0])
            ->update(['revoked_at' => now()]);
    }

    /**
     * Change a user's role. Only an admin may do this (UserPolicy),
     * an admin may not change their own role, and every change is
     * written to admin_audit_logs.
     */
    public function changeRole(User $admin, User $target, UserRole $role): void
    {
        Gate::forUser($admin)->authorize('updateRole', $target);

        if ($admin->id === $target->id) {
            throw ValidationException::withMessages([
                'role' => 'مدیر نمی‌تواند نقش خودش را تغییر دهد.',
            ]);
        }

        $oldRole = $target->role;

        if ($oldRole === $role) {
            return;
        }

        DB::transaction(function () use ($admin, $target, $role, $oldRole): void {
            $target->update(['role' => $role]);

            AdminAuditLog::create([
                'admin_user_id' => $admin->id,
                'action' => 'role.change',
                'target_user_id' => $target->id,
                'details' => json_encode([
                    'from' => $oldRole?->value,
                    'to' => $role->value,
                ]),
            ]);
        });
    }

    private function assertRegisterAllowed(string $email, string $ip): void
    {
        $windowStart = now()->subHour();

        $perIp = RegisterAttempt::query()
            ->where('ip', $ip)
            ->where('last_attempt_at', '>=', $windowStart)
            ->sum('attempts');

        if ($perIp >= self::REGISTER_MAX_PER_IP_PER_HOUR) {
            throw ValidationException::withMessages([
                'email' => 'تعداد ثبت‌نام از این آدرس بیش از حد مجاز است. لطفاً یک ساعت دیگر دوباره تلاش کنید.',
            ]);
        }

        $perEmail = RegisterAttempt::query()
            ->where('email', $email)
            ->where('last_attempt_at', '>=', $windowStart)
            ->sum('attempts');

        if ($perEmail >= self::REGISTER_MAX_PER_EMAIL_PER_HOUR) {
            throw ValidationException::withMessages([
                'email' => 'تعداد ثبت‌نام با این ایمیل بیش از حد مجاز است. لطفاً یک ساعت دیگر دوباره تلاش کنید.',
            ]);
        }
    }

    private function recordRegisterAttempt(string $email, string $ip): void
    {
        DB::transaction(function () use ($email, $ip): void {
            $row = RegisterAttempt::query()
                ->where('email', $email)
                ->where('ip', $ip)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                RegisterAttempt::create([
                    'email' => $email,
                    'ip' => $ip,
                    'attempts' => 1,
                    'last_attempt_at' => now(),
                ]);

                return;
            }

            $attempts = $row->last_attempt_at !== null
                && $row->last_attempt_at->gt(now()->subHour())
                ? $row->attempts + 1
                : 1;

            $row->update(['attempts' => $attempts, 'last_attempt_at' => now()]);
        });
    }
}

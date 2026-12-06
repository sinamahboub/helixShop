<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Log a guest in from a valid remember-me cookie. Runs after the
 * session is started (appended to the web group) and BEFORE the rest
 * of the request, so route middleware (auth) and controllers already
 * see the remembered user. Only touches guests; the token rotates
 * on every use and the session id is regenerated (no fixation).
 */
class LoginFromRememberToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $rememberToken = null;

        if (Auth::guest() && $request->hasCookie(AuthService::REMEMBER_COOKIE)) {
            $result = app(AuthService::class)
                ->loginFromRememberCookie((string) $request->cookie(AuthService::REMEMBER_COOKIE));

            if ($result !== null) {
                $request->session()->regenerate();
                $rememberToken = $result['remember_token'];
            }
        }

        $response = $next($request);

        if ($rememberToken !== null) {
            $response->headers->setCookie(cookie(
                AuthService::REMEMBER_COOKIE,
                $rememberToken,
                60 * 24 * AuthService::REMEMBER_DAYS,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                'lax',
            ));
        }

        return $response;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $result = $auth->attemptLogin(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->ip(),
            $request->boolean('remember'),
        );

        if ($result['user'] === null) {
            // Generic message on purpose: never reveal whether the
            // email exists or the password was wrong.
            return back()->withErrors([
                'email' => 'ایمیل یا رمز عبور درست نیست.',
            ]);
        }

        $request->session()->regenerate();

        $redirect = redirect()->intended('/');

        if ($result['remember_token'] !== null) {
            $redirect->withCookie(cookie(
                AuthService::REMEMBER_COOKIE,
                $result['remember_token'],
                60 * 24 * AuthService::REMEMBER_DAYS,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                'lax',
            ));
        }

        return $redirect;
    }

    public function destroy(Request $request, AuthService $auth): RedirectResponse
    {
        $auth->revokeRememberToken(
            $request->hasCookie(AuthService::REMEMBER_COOKIE)
                ? (string) $request->cookie(AuthService::REMEMBER_COOKIE)
                : null,
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->withCookie(cookie()->forget(AuthService::REMEMBER_COOKIE));
    }
}

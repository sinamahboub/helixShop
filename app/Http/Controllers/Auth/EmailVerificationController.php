<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): RedirectResponse|Response
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended('/');
        }

        return Inertia::render('Auth/VerifyEmail');
    }

    public function verify(Request $request, AuthService $auth): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $auth->verifyEmail($user, (string) $request->route('hash'));

        return redirect()->intended('/?verified=1');
    }

    public function send(Request $request, AuthService $auth): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $auth->sendVerification($user);
        }

        return back()->with('status', 'verification-link-sent');
    }
}

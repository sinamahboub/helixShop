<?php

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Support\Facades\URL;

test('register creates a customer and logs them in', function () {
    $response = $this->post('/register', [
        'name' => 'کاربر تست',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'mobile' => '09120000000',
    ]);

    $response->assertRedirect('/');
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();
    expect($user->role->value)->toBe('customer');
    expect($user->mobile)->toBe('09120000000');
});

test('register ignores a role field sent by the client', function () {
    $this->post('/register', [
        'name' => 'کاربر تست',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ]);

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();
    expect($user->role->value)->toBe('customer');
});

test('register rejects a short password', function () {
    $response = $this->post('/register', [
        'name' => 'کاربر تست',
        'email' => 'test@example.com',
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertSessionHasErrors('password');
    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
});

test('register rejects a duplicate email', function () {
    makeUser(['email' => 'dup@example.com']);

    $response = $this->post('/register', [
        'name' => 'کاربر دوم',
        'email' => 'dup@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
    expect(User::query()->where('email', 'dup@example.com')->count())->toBe(1);
});

test('login with a wrong password fails and creates no session', function () {
    $user = makeVerifiedUser(['email' => 'user@example.com']);

    $response = $this->post('/login', [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(LoginAttempt::query()->where('email', 'user@example.com')->first()->attempts)->toBe(1);
});

test('login with the right password succeeds', function () {
    makeVerifiedUser(['email' => 'user@example.com']);

    $response = $this->post('/login', [
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $response->assertRedirect('/');
    $this->assertAuthenticated();
});

test('login is throttled after five failed attempts', function () {
    makeVerifiedUser(['email' => 'user@example.com']);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => 'user@example.com', 'password' => 'wrong-password']);
    }

    // Even the right password is refused inside the 15-minute window.
    $response = $this->post('/login', ['email' => 'user@example.com', 'password' => 'password']);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    expect($response->getSession()->get('errors')->getBag('default')->first('email'))
        ->toContain('۱۵ دقیقه');
});

test('register is throttled per ip after ten registrations in one hour', function () {
    $auth = app(AuthService::class);

    for ($i = 0; $i < 10; $i++) {
        $auth->register([
            'name' => "User $i",
            'email' => "user$i@example.com",
            'password' => 'password123',
        ], '127.0.0.1');
    }

    $auth->register([
        'name' => 'User 10',
        'email' => 'user10@example.com',
        'password' => 'password123',
    ], '127.0.0.1');
})->throws(Illuminate\Validation\ValidationException::class);

test('email verification with a valid signed url verifies the user', function () {
    $user = makeUser(['email' => 'verify@example.com']);

    $url = URL::signedRoute('verification.verify', [
        'id' => $user->id,
        'hash' => sha1($user->getEmailForVerification()),
    ]);

    $response = $this->actingAs($user)->get($url);

    $response->assertRedirect('/?verified=1');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('email verification with a wrong hash does not verify', function () {
    $user = makeUser(['email' => 'verify@example.com']);

    $url = URL::signedRoute('verification.verify', [
        'id' => $user->id,
        'hash' => sha1('other@example.com'),
    ]);

    $this->actingAs($user)->get($url);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a verified user visiting the verify notice is sent home', function () {
    $user = makeVerifiedUser();

    $this->actingAs($user)->get('/email/verify')->assertRedirect('/');
});

test('remember token logs the user in and rotates on use', function () {
    $user = makeVerifiedUser();
    $auth = app(AuthService::class);

    $cookie = $auth->issueRememberToken($user);

    $first = $auth->loginFromRememberCookie($cookie);
    expect($first)->not->toBeNull();
    expect($first['user']->id)->toBe($user->id);
    expect($first['remember_token'])->not->toBe($cookie);

    // The old cookie value no longer works after rotation.
    expect($auth->loginFromRememberCookie($cookie))->toBeNull();

    // The rotated value works.
    $second = $auth->loginFromRememberCookie($first['remember_token']);
    expect($second)->not->toBeNull();
    expect($second['user']->id)->toBe($user->id);
});

test('a tampered remember cookie logs nobody in', function () {
    $user = makeVerifiedUser();
    $auth = app(AuthService::class);

    $cookie = $auth->issueRememberToken($user);

    expect($auth->loginFromRememberCookie($cookie.'x'))->toBeNull();
    expect($auth->loginFromRememberCookie('not-a-cookie'))->toBeNull();
    expect($auth->loginFromRememberCookie(''))->toBeNull();
});

test('logout revokes the remember token', function () {
    $user = makeVerifiedUser();
    $auth = app(AuthService::class);

    $cookie = $auth->issueRememberToken($user);
    $auth->revokeRememberToken($cookie);

    expect($auth->loginFromRememberCookie($cookie))->toBeNull();
    expect($user->fresh()->rememberTokens()->first()->revoked_at)->not->toBeNull();
});

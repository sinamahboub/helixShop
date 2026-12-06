<?php

use App\Enums\UserRole;
use App\Models\AdminAuditLog;
use App\Models\User;

test('an admin can change another user’s role and it is audit-logged', function () {
    $admin = makeAdmin();
    $user = makeVerifiedUser(['role' => UserRole::Customer]);

    $response = $this->actingAs($admin)
        ->patch(route('admin.users.role', $user), ['role' => 'admin']);

    $response->assertRedirect();
    expect($user->fresh()->role)->toBe(UserRole::Admin);

    $log = AdminAuditLog::query()->firstOrFail();
    expect($log->admin_user_id)->toBe($admin->id);
    expect($log->target_user_id)->toBe($user->id);
    expect($log->action)->toBe('role.change');
    expect(json_decode($log->details, true))->toBe(['from' => 'customer', 'to' => 'admin']);
});

test('an admin cannot change their own role', function () {
    $admin = makeAdmin();

    $response = $this->actingAs($admin)
        ->patch(route('admin.users.role', $admin), ['role' => 'customer']);

    $response->assertSessionHasErrors('role');
    expect($admin->fresh()->role)->toBe(UserRole::Admin);
    expect(AdminAuditLog::query()->count())->toBe(0);
});

test('a customer cannot change anyone’s role', function () {
    $customer = makeVerifiedUser(['role' => UserRole::Customer]);
    $target = makeVerifiedUser(['role' => UserRole::Customer]);

    $this->actingAs($customer)
        ->patch(route('admin.users.role', $target), ['role' => 'admin'])
        ->assertForbidden();

    expect($target->fresh()->role)->toBe(UserRole::Customer);
    expect(AdminAuditLog::query()->count())->toBe(0);
});

test('a guest cannot change anyone’s role', function () {
    $target = makeVerifiedUser();

    $this->patch(route('admin.users.role', $target), ['role' => 'admin'])
        ->assertRedirect(route('login'));
});

test('changing a role to the same value writes no audit log', function () {
    $admin = makeAdmin();
    $user = makeVerifiedUser(['role' => UserRole::Customer]);

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $user), ['role' => 'customer'])
        ->assertRedirect();

    expect($user->fresh()->role)->toBe(UserRole::Customer);
    expect(AdminAuditLog::query()->count())->toBe(0);
});

test('an invalid role value is rejected', function () {
    $admin = makeAdmin();
    $user = makeVerifiedUser();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $user), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');

    expect($user->fresh()->role)->toBe(UserRole::Customer);
});

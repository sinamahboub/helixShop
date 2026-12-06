<?php

use App\Enums\CouponType;
use App\Enums\PerUserLimitMode;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Every Feature test runs against a fresh test database (helixshop_test
| on MariaDB, see phpunit.xml). Migrations are MySQL-only (CHECK
| constraints via ALTER TABLE), so sqlite cannot be used here.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
|
| Small factories for the models that have no factory class. All data is
| fake test data; nothing here touches the real database or real payment.
|
*/

function makeUser(array $overrides = []): User
{
    // Users are created directly, not via the factory: UserFactory sets
    // remember_token, but the users table has no such column (by design,
    // task 76), so the factory crashes on insert. See the QA bug report.
    return User::forceCreate(array_merge([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password',
        'role' => UserRole::Customer,
    ], $overrides));
}

function makeVerifiedUser(array $overrides = []): User
{
    return makeUser(array_merge(['email_verified_at' => now()], $overrides));
}

function makeAdmin(array $overrides = []): User
{
    return makeVerifiedUser(array_merge(['role' => UserRole::Admin], $overrides));
}

function makeProduct(array $overrides = []): Product
{
    return Product::create(array_merge([
        'title' => 'دوره تست '.fake()->unique()->word(),
        'slug' => 'test-course-'.fake()->unique()->word(),
        'price' => 100000,
        'is_active' => true,
        'product_type' => 'course',
    ], $overrides));
}

function makeCoupon(array $overrides = []): Coupon
{
    return Coupon::create(array_merge([
        'code' => 'TEST'.strtoupper(fake()->unique()->lexify('????')),
        'type' => CouponType::Percent,
        'value' => 10,
        'min_order_amount' => 0,
        'per_user_limit_mode' => PerUserLimitMode::None,
        'is_active' => true,
    ], $overrides));
}

function makeEnrollment(User $user, Product $product, array $overrides = []): \App\Models\Enrollment
{
    // Enrollments always belong to an order (order_id is NOT NULL), so
    // a minimal order + item are created first, like grantEnrollments does.
    $order = \App\Models\Order::forceCreate([
        'order_number' => 'HS-TEST-'.strtoupper(fake()->unique()->lexify('????????')),
        'user_id' => $user->id,
        'user_name' => $user->name,
        'user_mobile' => '09120000000',
        'total_amount' => $product->price,
        'payable_amount' => $product->price,
        'inventory_reserved_until' => now()->addMinutes(15),
    ]);
    $item = $order->items()->create([
        'product_id' => $product->id,
        'product_title' => $product->title,
        'quantity' => 1,
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    return \App\Models\Enrollment::create(array_merge([
        'user_id' => $user->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'order_item_id' => $item->id,
        'status' => \App\Enums\EnrollmentStatus::Active,
        'granted_at' => now(),
        'download_count' => 0,
    ], $overrides));
}

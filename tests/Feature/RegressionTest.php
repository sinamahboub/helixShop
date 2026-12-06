<?php

use App\Models\Category;

test('the home page loads', function () {
    $this->get('/')->assertOk();
});

test('the home page loads with products and categories present', function () {
    $category = Category::create(['name' => 'برنامه‌نویسی', 'slug' => 'programming']);
    makeProduct(['category_id' => $category->id, 'price' => 5000000]);

    $this->get('/')->assertOk();
});

test('an active course page loads and an inactive one 404s', function () {
    $active = makeProduct(['is_active' => true]);
    $inactive = makeProduct(['is_active' => false]);

    $this->get(route('courses.show', $active))->assertOk();
    $this->get(route('courses.show', $inactive))->assertNotFound();
});

test('a category page loads only for categories with real products', function () {
    $withProduct = Category::create(['name' => 'دارد', 'slug' => 'has-products']);
    makeProduct(['category_id' => $withProduct->id]);

    $empty = Category::create(['name' => 'خالی', 'slug' => 'empty-cat']);

    $this->get(route('categories.show', $withProduct))->assertOk();
    $this->get(route('categories.show', $empty))->assertNotFound();
});

test('the categories index loads', function () {
    $this->get(route('categories.index'))->assertOk();
});

test('my courses loads for a verified user', function () {
    $user = makeVerifiedUser();

    $this->actingAs($user)->get(route('my-courses.index'))->assertOk();
});

test('my courses redirects a guest to login', function () {
    $this->get(route('my-courses.index'))->assertRedirect(route('login'));
});

test('the login and register pages load for guests', function () {
    $this->get(route('login'))->assertOk();
    $this->get(route('register'))->assertOk();
});

test('an unverified user is sent to email verification from checkout', function () {
    $user = makeUser(); // unverified
    $product = makeProduct();

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->get(route('checkout.create'))
        ->assertRedirect(route('verification.notice'));
});

<?php

use App\Contracts\ZarinPalGateway;
use App\Enums\CouponType;
use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;

class FakeZarinPalGateway implements ZarinPalGateway
{
    public array $requestCalls = [];

    public array $verifyCalls = [];

    /** @var array{code: int, ref_id: ?string, card_pan: ?string} */
    public array $verifyResult = ['code' => 100, 'ref_id' => 'REF-TEST-1', 'card_pan' => null];

    public bool $throwOnRequest = false;

    public bool $throwOnVerify = false;

    public function requestPayment(int $amountRials, string $description, string $callbackUrl, array $metadata = []): array
    {
        $this->requestCalls[] = compact('amountRials', 'description', 'callbackUrl', 'metadata');

        if ($this->throwOnRequest) {
            throw new RuntimeException('gateway unreachable in test');
        }

        return ['authority' => 'AUTH-TEST-'.count($this->requestCalls)];
    }

    public function verifyPayment(string $authority, int $amountRials): array
    {
        $this->verifyCalls[] = compact('authority', 'amountRials');

        if ($this->throwOnVerify) {
            throw new RuntimeException('gateway unreachable in test');
        }

        return $this->verifyResult;
    }

    public function startPayUrl(string $authority): string
    {
        return 'https://sandbox.zarinpal.com/pg/StartPay/'.$authority;
    }
}

function bindFakeGateway(?FakeZarinPalGateway $fake = null): FakeZarinPalGateway
{
    $fake ??= new FakeZarinPalGateway();
    app()->bind(ZarinPalGateway::class, fn () => $fake);

    return $fake;
}

function checkoutPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'مشتری تست',
        'email' => 'customer@example.com',
        'mobile' => '09120000000',
    ], $overrides);
}

test('a guest can add an active product to the cart', function () {
    $product = makeProduct(['price' => 250000]);

    $response = $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $cartPage = $this->get('/cart');
    $cartPage->assertOk();
    $cartPage->assertInertia(fn ($page) => $page
        ->where('subtotal', 500000)
        ->where('payable', 500000)
        ->has('items', 1));
});

test('an inactive product cannot be added to the cart', function () {
    $product = makeProduct(['is_active' => false]);

    $response = $this->post('/cart', ['product_id' => $product->id]);

    $response->assertSessionHasErrors('cart');
});

test('adding a product with quantity zero is rejected', function () {
    $product = makeProduct();

    $this->post('/cart', ['product_id' => $product->id, 'quantity' => 0])
        ->assertSessionHasErrors('quantity');
});

test('adding a product the user already owns is rejected', function () {
    $user = makeVerifiedUser();
    $product = makeProduct();
    makeEnrollment($user, $product);

    $response = $this->actingAs($user)->post('/cart', ['product_id' => $product->id]);

    $response->assertSessionHasErrors('cart');
});

test('checkout with an empty cart redirects back to the cart', function () {
    $user = makeVerifiedUser();

    $this->actingAs($user)
        ->post('/checkout', checkoutPayload())
        ->assertRedirect(route('cart.index'))
        ->assertSessionHasErrors('cart');
});

test('checkout creates an order priced from the database and starts payment', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => 120000]);
    $fake = bindFakeGateway();

    $response = $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->post('/checkout', checkoutPayload());

    $response->assertRedirect('https://sandbox.zarinpal.com/pg/StartPay/AUTH-TEST-1');

    $order = Order::query()->firstOrFail();
    expect($order->total_amount)->toBe(120000);
    expect($order->payable_amount)->toBe(120000);
    expect($order->payment_status)->toBe(PaymentStatus::Pending);
    expect($order->order_status)->toBe(OrderStatus::Pending);
    expect($order->items)->toHaveCount(1);
    expect($fake->requestCalls)->toHaveCount(1);
    // Amounts are sent to ZarinPal in Rials: Toman x 10.
    expect($fake->requestCalls[0]['amountRials'])->toBe(1200000);
});

test('checkout prices come from the database, not the client', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => 100000]);
    bindFakeGateway();

    // The price changes after the item is in the cart: the order must
    // use the current database price, because the cart stores ids only.
    $product->update(['price' => 150000]);

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->post('/checkout', checkoutPayload());

    expect(Order::query()->firstOrFail()->total_amount)->toBe(150000);
});

test('checkout applies a percent coupon', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => 100000]);
    $coupon = makeCoupon(['type' => CouponType::Percent, 'value' => 10]);
    bindFakeGateway();

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1], 'cart_coupon_code' => $coupon->code])
        ->post('/checkout', checkoutPayload());

    $order = Order::query()->firstOrFail();
    expect($order->discount_amount)->toBe(10000);
    expect($order->payable_amount)->toBe(90000);
    expect($order->coupon_id)->toBe($coupon->id);
});

test('checkout rejects an expired coupon that is still in the session', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => 100000]);
    $coupon = makeCoupon(['valid_until' => now()->subDay()]);
    bindFakeGateway();

    $response = $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1], 'cart_coupon_code' => $coupon->code])
        ->post('/checkout', checkoutPayload());

    $response->assertSessionHasErrors('coupon');
    expect(Order::query()->count())->toBe(0);
});

test('a fully discounted order is marked paid without touching the gateway', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => 100000]);
    $coupon = makeCoupon(['type' => CouponType::Fixed, 'value' => 100000]);
    $fake = bindFakeGateway();

    $response = $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1], 'cart_coupon_code' => $coupon->code])
        ->post('/checkout', checkoutPayload());

    $order = Order::query()->firstOrFail();
    $response->assertRedirect(route('orders.show', $order));

    expect($order->payable_amount)->toBe(0);
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Successful);
    expect($fake->requestCalls)->toHaveCount(0);
    expect($order->fresh()->enrollments)->toHaveCount(1);
    expect($coupon->fresh()->used_count)->toBe(1);
});

test('checkout refuses a product the user already owns', function () {
    $user = makeVerifiedUser();
    $product = makeProduct();
    makeEnrollment($user, $product);
    bindFakeGateway();

    // makeEnrollment creates one order row of its own; checkout must
    // not add another one.
    $ordersBefore = Order::query()->count();

    $response = $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->post('/checkout', checkoutPayload());

    $response->assertSessionHasErrors('checkout');
    expect(Order::query()->count())->toBe($ordersBefore);
});

test('checkout refuses a product whose capacity is full', function () {
    $buyer = makeVerifiedUser();
    $other = makeVerifiedUser();
    $product = makeProduct(['capacity' => 1]);
    makeEnrollment($other, $product);
    bindFakeGateway();

    // makeEnrollment creates one order row of its own; checkout must
    // not add another one.
    $ordersBefore = Order::query()->count();

    $response = $this->actingAs($buyer)
        ->withSession(['cart' => [$product->id => 1]])
        ->post('/checkout', checkoutPayload());

    $response->assertSessionHasErrors('checkout');
    expect(Order::query()->count())->toBe($ordersBefore);
});

test('checkout requires a verified email', function () {
    $user = makeUser(); // unverified
    $product = makeProduct();

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1]])
        ->post('/checkout', checkoutPayload())
        ->assertRedirect(route('verification.notice'));
});

test('expired reservations are released with their coupon usage', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => 100000]);
    $coupon = makeCoupon(['type' => CouponType::Fixed, 'value' => 5000]);
    bindFakeGateway();

    $this->actingAs($user)
        ->withSession(['cart' => [$product->id => 1], 'cart_coupon_code' => $coupon->code])
        ->post('/checkout', checkoutPayload());

    $order = Order::query()->firstOrFail();
    $order->update(['inventory_reserved_until' => now()->subMinute()]);

    $released = app(OrderService::class)->releaseExpiredReservations();

    expect($released)->toBe(1);
    expect($order->fresh()->order_status)->toBe(OrderStatus::Cancelled);
    expect($order->fresh()->inventory_status->value)->toBe('released');
    expect($order->fresh()->couponUsages()->first()->status->value)->toBe('released');
});

test('a guest cannot see another user’s order', function () {
    $owner = makeVerifiedUser();
    $other = makeVerifiedUser();
    $product = makeProduct();
    bindFakeGateway();

    $this->actingAs($owner)
        ->withSession(['cart' => [$product->id => 1]])
        ->post('/checkout', checkoutPayload());

    $order = Order::query()->firstOrFail();

    $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
    $this->actingAs($owner)->get(route('orders.show', $order))->assertOk();
});

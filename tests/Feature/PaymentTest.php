<?php

use App\Contracts\ZarinPalGateway;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\PaymentService;
use App\Services\ZarinPalHttpGateway;
use Illuminate\Support\Facades\Http;

function makePendingOrder(int $price = 100000, ?Coupon $coupon = null): Order
{
    $user = makeVerifiedUser();
    $product = makeProduct(['price' => $price]);
    bindFakeGateway();

    $session = ['cart' => [$product->id => 1]];
    if ($coupon !== null) {
        $session['cart_coupon_code'] = $coupon->code;
    }

    test()->actingAs($user)->withSession($session)->post('/checkout', checkoutPayload());

    return Order::query()->firstOrFail();
}

test('start payment stores the authority and the transaction', function () {
    $order = makePendingOrder();
    // makePendingOrder already bound a fake and used it once at checkout;
    // reuse the same fake so the authority stays unique.
    $fake = app(ZarinPalGateway::class);
    $payments = app(PaymentService::class);

    $transaction = $payments->startPayment($order, 'https://example.com/payment/callback');

    expect($transaction->authority)->toBe('AUTH-TEST-2');
    expect($transaction->amount)->toBe(100000);
    expect($fake->requestCalls[1]['amountRials'])->toBe(1000000);
    expect(PaymentTransaction::query()->count())->toBe(2); // checkout + this one
});

test('a successful callback marks the order paid and grants the enrollment', function () {
    $order = makePendingOrder();
    $fake = bindFakeGateway();

    $response = test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=OK');

    $response->assertRedirect(route('orders.show', $order));
    expect($fake->verifyCalls)->toHaveCount(1);
    expect($fake->verifyCalls[0]['amountRials'])->toBe(1000000);

    $fresh = $order->fresh();
    expect($fresh->payment_status->value)->toBe('successful');
    expect($fresh->order_status->value)->toBe('processing');
    expect($fresh->paid_at)->not->toBeNull();
    expect($fresh->enrollments)->toHaveCount(1);
    expect($fresh->enrollments->first()->status->value)->toBe('active');
    expect($fresh->transactions()->first()->ref_id)->toBe('REF-TEST-1');
});

test('a second callback for the same payment has no second effect', function () {
    $order = makePendingOrder();
    $fake = bindFakeGateway();
    $fake->verifyResult = ['code' => 101, 'ref_id' => 'REF-TEST-1', 'card_pan' => null];

    test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=OK');
    $response = test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=OK');

    $response->assertRedirect(route('orders.show', $order));
    $fresh = $order->fresh();
    expect($fresh->enrollments)->toHaveCount(1);
    expect($fresh->statusLogs()->count())->toBe(2); // created + paid once
    expect($fake->verifyCalls)->toHaveCount(1); // second callback short-circuits
});

test('a cancelled payment at the gateway fails the order without enrollment', function () {
    $order = makePendingOrder();
    $fake = bindFakeGateway();

    test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=NOK');

    $fresh = $order->fresh();
    expect($fresh->payment_status->value)->toBe('failed');
    expect($fresh->enrollments)->toHaveCount(0);
    expect($fake->verifyCalls)->toHaveCount(0);
});

test('a callback with an unknown authority pays nothing', function () {
    $order = makePendingOrder();
    bindFakeGateway();

    $response = test()->get('/payment/callback?Authority=AUTH-UNKNOWN&Status=OK');

    $response->assertRedirect(route('cart.index'));
    $response->assertSessionHasErrors('payment');
    expect($order->fresh()->payment_status->value)->toBe('pending');
});

test('a callback the gateway rejects fails the order', function () {
    $order = makePendingOrder();
    $fake = bindFakeGateway();
    $fake->verifyResult = ['code' => -1, 'ref_id' => null, 'card_pan' => null];

    test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=OK');

    $fresh = $order->fresh();
    expect($fresh->payment_status->value)->toBe('failed');
    expect($fresh->enrollments)->toHaveCount(0);
});

test('a verify error flags the order for reconciliation instead of paying it', function () {
    $order = makePendingOrder();
    $fake = bindFakeGateway();
    $fake->throwOnVerify = true;

    $response = test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=OK');

    // The customer must land back on the order page with an error, not a 500.
    $response->assertRedirect(route('orders.show', $order));

    $fresh = $order->fresh();
    expect($fresh->payment_status->value)->toBe('pending');
    expect($fresh->reconciliation_status->value)->toBe('required');
    expect($fresh->reconciliationEvents)->toHaveCount(1);
    expect($fresh->enrollments)->toHaveCount(0);
});

test('retrying a paid order does not start a second payment', function () {
    $order = makePendingOrder();
    $fake = bindFakeGateway();

    test()->get('/payment/callback?Authority=AUTH-TEST-1&Status=OK');
    $callsBefore = count($fake->requestCalls);

    $user = $order->user;
    $response = test()->actingAs($user)->post(route('orders.pay', $order));

    $response->assertRedirect(route('orders.show', $order));
    expect(count($fake->requestCalls))->toBe($callsBefore);
});

test('retrying a cancelled order is refused', function () {
    $order = makePendingOrder();
    bindFakeGateway();

    app(App\Services\OrderService::class)->cancel($order->fresh());

    $response = test()->actingAs($order->user)->post(route('orders.pay', $order));

    $response->assertSessionHasErrors('payment');
});

test('the real gateway posts to the sandbox host in rials when sandbox is on', function () {
    config(['services.zarinpal.sandbox' => true, 'services.zarinpal.merchant_id' => 'SANDBOX-MERCHANT']);

    Http::fake([
        'sandbox.zarinpal.com/*' => Http::response(['data' => ['code' => 100, 'authority' => 'SANDBOX-AUTH']], 200),
    ]);

    $gateway = app(ZarinPalHttpGateway::class);
    $result = $gateway->requestPayment(1000000, 'پرداخت سفارش تست', 'https://example.com/payment/callback');

    expect($result['authority'])->toBe('SANDBOX-AUTH');
    Http::assertSent(function ($request) {
        return $request->url() === 'https://sandbox.zarinpal.com/pg/v4/payment/request.json'
            && $request->data()['amount'] === 1000000
            && $request->data()['merchant_id'] === 'SANDBOX-MERCHANT';
    });
    expect($gateway->startPayUrl('SANDBOX-AUTH'))->toBe('https://sandbox.zarinpal.com/pg/StartPay/SANDBOX-AUTH');
});

test('the real gateway refuses to call zarinpal without a merchant id', function () {
    config(['services.zarinpal.merchant_id' => '']);

    $gateway = app(ZarinPalHttpGateway::class);
    $gateway->requestPayment(1000000, 'پرداخت سفارش تست', 'https://example.com/payment/callback');
})->throws(RuntimeException::class);

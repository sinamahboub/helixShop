<?php

use App\Enums\EnrollmentStatus;
use App\Models\DownloadToken;
use App\Models\Enrollment;
use App\Models\Order;
use App\Services\AccessService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

function makeEnrollmentWithFile(int $downloadCount = 0, array $productOverrides = []): array
{
    $user = makeVerifiedUser();
    $product = makeProduct(array_merge(['file_ref' => 'courses/test-course.zip'], $productOverrides));

    Storage::fake('local');
    Storage::disk('local')->put('courses/test-course.zip', 'fake-course-content');

    // Enrollments always belong to a paid order in the real flow
    // (AccessService::grantEnrollments), and order_id has no default.
    $order = Order::forceCreate([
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

    $enrollment = Enrollment::create([
        'user_id' => $user->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'order_item_id' => $item->id,
        'status' => EnrollmentStatus::Active,
        'granted_at' => now(),
        'download_count' => $downloadCount,
    ]);

    return [$user, $product, $enrollment];
}

function downloadSignedUrl(Enrollment $enrollment, string $token): string
{
    return URL::temporarySignedRoute(
        'downloads.file',
        now()->addMinutes(60),
        ['token' => $token],
    );
}

test('a download succeeds and counts once', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();

    $response = $this->actingAs($user)->post(route('downloads.create', $enrollment));

    $response->assertRedirect();
    $signedUrl = $response->getTargetUrl();

    $file = $this->actingAs($user)->get($signedUrl);
    $file->assertOk();
    expect($enrollment->fresh()->download_count)->toBe(1);
});

test('the download cap is five: the fifth download works, the sixth is refused', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile(4);

    // Fifth download: allowed.
    $response = $this->actingAs($user)->post(route('downloads.create', $enrollment));
    $response->assertRedirect();
    $this->actingAs($user)->get($response->getTargetUrl())->assertOk();
    expect($enrollment->fresh()->download_count)->toBe(5);

    // Sixth download: refused, count stays at five.
    $refused = $this->actingAs($user)->post(route('downloads.create', $enrollment));
    $refused->assertSessionHasErrors('download');
    expect($enrollment->fresh()->download_count)->toBe(5);
});

test('a download link cannot be used twice', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();

    $response = $this->actingAs($user)->post(route('downloads.create', $enrollment));
    $signedUrl = $response->getTargetUrl();

    $this->actingAs($user)->get($signedUrl)->assertOk();
    $this->actingAs($user)->get($signedUrl)->assertStatus(410);
    expect($enrollment->fresh()->download_count)->toBe(1);
});

test('another user cannot download from someone else’s enrollment', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();
    $other = makeVerifiedUser();

    $this->actingAs($other)->post(route('downloads.create', $enrollment))->assertForbidden();
    expect($enrollment->fresh()->download_count)->toBe(0);
});

test('a revoked enrollment cannot download', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();
    $enrollment->update(['status' => EnrollmentStatus::Revoked]);

    $this->actingAs($user)->post(route('downloads.create', $enrollment))
        ->assertSessionHasErrors('download');
    expect($enrollment->fresh()->download_count)->toBe(0);
});

test('an expired enrollment cannot download', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();
    $enrollment->update(['expires_at' => now()->subDay()]);

    $this->actingAs($user)->post(route('downloads.create', $enrollment))
        ->assertSessionHasErrors('download');
    expect($enrollment->fresh()->download_count)->toBe(0);
});

test('a missing file returns 404 and does not count as a download', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['file_ref' => 'courses/missing.zip']);
    Storage::fake('local');

    $enrollment = makeEnrollment($user, $product);

    $response = $this->actingAs($user)->post(route('downloads.create', $enrollment));
    $response->assertRedirect();

    $this->actingAs($user)->get($response->getTargetUrl())->assertNotFound();
    expect($enrollment->fresh()->download_count)->toBe(0);
});

test('a file_ref with path traversal is rejected and does not count', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['file_ref' => '../.env']);
    Storage::fake('local');

    $enrollment = makeEnrollment($user, $product);

    $response = $this->actingAs($user)->post(route('downloads.create', $enrollment));
    $response->assertRedirect();

    $this->actingAs($user)->get($response->getTargetUrl())->assertNotFound();
    expect($enrollment->fresh()->download_count)->toBe(0);
});

test('an expired download token is refused', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();
    $access = app(AccessService::class);

    ['token' => $raw] = $access->createDownloadToken($enrollment, App\Enums\DownloadScope::CourseFile, null, 60);
    DownloadToken::query()->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($user)->get(downloadSignedUrl($enrollment, $raw))->assertStatus(410);
    expect($enrollment->fresh()->download_count)->toBe(0);
});

test('an unknown download token is refused', function () {
    [$user, $product, $enrollment] = makeEnrollmentWithFile();

    $this->actingAs($user)
        ->get(downloadSignedUrl($enrollment, 'no-such-token'))
        ->assertNotFound();
});

test('a product without a file cannot start a download', function () {
    $user = makeVerifiedUser();
    $product = makeProduct(['file_ref' => null]);

    $enrollment = makeEnrollment($user, $product);

    $this->actingAs($user)->post(route('downloads.create', $enrollment))
        ->assertSessionHasErrors('download');
});

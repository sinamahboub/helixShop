<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyCoursesController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Public browsing (task 80): categories and course detail per spec v3.
// Only categories with real products have a page; inactive products 404.
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{product:slug}', [CourseController::class, 'show'])->name('courses.show');

// Authentication (task 78). Pages Auth/Register, Auth/Login and
// Auth/VerifyEmail are built by the frontend task (80).
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Role changes are admin-only (UserPolicy::updateRole) and always
    // written to admin_audit_logs by AuthService::changeRole.
    Route::patch('/admin/users/{user}/role', [UserRoleController::class, 'update'])->name('admin.users.role');
});

// Admin panel (task 83). Plain, functional pages under Admin/*; admin
// pages are admin-only (policies + isAdmin checks in the controllers).
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('products', AdminProductController::class)->except(['show']);
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::resource('coupons', AdminCouponController::class)->except(['show']);
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show']);
    Route::patch('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    Route::resource('users', AdminUserController::class)->only(['index', 'show']);
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});

// Shop (task 79). Pages Cart/Index, Checkout/Index, Orders/Index and
// Orders/Show are built by the frontend task (80).
// The cart lives in the session, so guests can fill it; checkout, orders
// and downloads need a logged-in user with a verified email.
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/my-courses', [MyCoursesController::class, 'index'])->name('my-courses.index');
    Route::post('/orders/{order}/pay', [PaymentController::class, 'retry'])->middleware('throttle:10,1')->name('orders.pay');
    Route::post('/downloads/enrollments/{enrollment}', [DownloadController::class, 'create'])->name('downloads.create');
});

// ZarinPal returns the customer here; the customer may or may not be
// logged in at this point, so the callback is public. The authority is
// looked up in the database and the amount comes from the stored order;
// nothing from the query string is trusted.
Route::get('/payment/callback', [PaymentController::class, 'callback'])->middleware('throttle:30,1')->name('payment.callback');

// One-time download links are temporary signed URLs (60 minutes);
// the token itself is also checked against its stored hash.
Route::get('/downloads/file/{token}', [DownloadController::class, 'file'])->middleware('signed')->name('downloads.file');

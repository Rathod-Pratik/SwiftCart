<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\S3Controller;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->middleware('throttle:6,1');
    Route::post('/signup', [AuthController::class, 'signup'])->middleware('guest');
    Route::post('/forgot-password', [AuthController::class, 'forgetPassword'])->middleware('guest');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('guest');

    // S3 signed-URL endpoint — available to all authenticated users
    Route::middleware(['auth'])->get('/s3/sign', [S3Controller::class, 'sign']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/services', [ServiceController::class, 'index']);

    Route::middleware(['auth', 'role:admin'])->group(function (): void {
        Route::get('/admin/dashboard/stats', [AdminDashboardController::class, 'stats']);
        Route::match(['put', 'patch'], '/admin/products/{product}/flags', [ProductController::class, 'updateAdminFlags']);
        Route::delete('/admin/products/{product}', [ProductController::class, 'adminDestroy']);
        Route::get('/users', [AuthController::class, 'indexUsers']);
        Route::get('/users/{id}', [AuthController::class, 'getUserById']);
        Route::get('/vendors', [AuthController::class, 'indexVendors']);
        Route::get('/vendors/{id}', [AuthController::class, 'getVendorById']);
        Route::get('/vendor-applications', [VendorController::class, 'index']);
        Route::get('/vendor-applications/{vendor}', [VendorController::class, 'show']);
        Route::patch('/vendor-applications/{vendor}/status', [VendorController::class, 'updateStatus']);
        Route::get('/admin/queries', [ConversationController::class, 'adminIndex']);
        Route::get('/admin/queries/{conversation}', [ConversationController::class, 'adminShow']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    });

    Route::middleware(['auth', 'role:vendor', 'vendor.approved'])->group(function (): void {
        Route::post('/products', [ProductController::class, 'store']);
        Route::get('/vendor/products/stats', [ProductController::class, 'vendorStats']);
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::get('/vendor/orders', [OrderController::class, 'vendorIndex']);
        Route::get('/vendor/orders/stats', [OrderController::class, 'vendorStats']);
        Route::get('/vendor/orders/{order}', [OrderController::class, 'vendorShow']);
        Route::patch('/vendor/orders/{order}/status', [OrderController::class, 'vendorUpdateStatus']);
        Route::get('/vendor/ratings/products', [ReviewController::class, 'vendorProducts']);
        Route::get('/vendor/ratings/products/{product}', [ReviewController::class, 'vendorProductReviews']);
        Route::get('/vendor/queries', [ConversationController::class, 'vendorIndex']);
        Route::get('/vendor/queries/stats', [ConversationController::class, 'vendorStats']);
        Route::get('/vendor/queries/{conversation}', [ConversationController::class, 'vendorShow']);
        Route::get('/vendor/queries/{conversation}/messages', [MessageController::class, 'index']);
        Route::post('/vendor/queries/{conversation}/messages', [MessageController::class, 'store']);
    });

    Route::middleware(['auth', 'role:vendor'])->group(function (): void {
        Route::get('/vendor/coupons', [CouponController::class, 'vendorIndex']);
        Route::post('/vendor/coupons', [CouponController::class, 'vendorStore']);
        Route::get('/vendor/coupons/{coupon}', [CouponController::class, 'vendorShow']);
        Route::match(['put', 'patch'], '/vendor/coupons/{coupon}', [CouponController::class, 'vendorUpdate']);
        Route::delete('/vendor/coupons/{coupon}', [CouponController::class, 'vendorDestroy']);
        Route::get('/vendor/services', [ServiceController::class, 'index']);
        Route::post('/vendor/services', [ServiceController::class, 'store']);
        Route::get('/vendor/services/{service}', [ServiceController::class, 'show']);
        Route::match(['put', 'patch'], '/vendor/services/{service}', [ServiceController::class, 'update']);
        Route::delete('/vendor/services/{service}', [ServiceController::class, 'destroy']);
        Route::patch('/vendor/bank-details', [AuthController::class, 'updateBankDetails']);
        Route::post('/vendor/documents', [VendorController::class, 'updateDocuments']);
        Route::get('/vendor-application', [VendorController::class, 'myApplication']);
        Route::get('/vendor/notifications', [NotificationController::class, 'index']);
        Route::patch('/vendor/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/vendor/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/vendor/notifications/{id}', [NotificationController::class, 'destroy']);
    });

    Route::middleware(['auth', 'role:admin'])->group(function (): void {
        Route::get('/coupons', [CouponController::class, 'index']);
        Route::post('/coupons', [CouponController::class, 'store']);
        Route::match(['put', 'patch'], '/coupons/{coupon}', [CouponController::class, 'update']);
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy']);
    });

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::post('/conversations', [ConversationController::class, 'store']);

        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);
        Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store']);
    });

    Route::middleware(['auth'])->group(function (): void {
        Route::post('/vendor-register', [VendorController::class, 'store']);
        Route::post('/vendors/register', [VendorController::class, 'store']);
        Route::get('/vendor-application', [VendorController::class, 'myApplication']);
        Route::get('/vendors/{vendor}/verification-document', [VendorController::class, 'downloadVerificationDocument']);
        Route::get('/vendors/{vendor}/kyc-document/{type}', [VendorController::class, 'downloadKycDocument']);
        Route::get('/profile', [AuthController::class, 'getProfile']);
        Route::patch('/profile', [AuthController::class, 'updateProfile']);
        Route::delete('/profile', [AuthController::class, 'deleteAccount']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/verify-coupon', [CouponController::class, 'VerifyCoupon']);
        Route::prefix('notifications')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::patch('/{id}/read', [NotificationController::class, 'markAsRead']);
            Route::patch('/{id}/unread', [NotificationController::class, 'markAsUnread']);
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
            Route::delete('/{id}', [NotificationController::class, 'destroy']);
        });

        Route::prefix('wishlists')->group(function (): void {
            Route::get('/count', [WishlistController::class, 'count']);
            Route::post('/toggle', [WishlistController::class, 'toggle']);
            Route::delete('/product/{productId}', [WishlistController::class, 'destroyByProduct']);
            Route::get('/', [WishlistController::class, 'index']);
            Route::post('/', [WishlistController::class, 'store']);
            Route::get('/{wishlist}', [WishlistController::class, 'show']);
            Route::delete('/{wishlist}', [WishlistController::class, 'destroy']);
        });
        Route::prefix('reviews')->group(function (): void {
            Route::post('/', [ReviewController::class, 'store']);
            Route::match(['put', 'patch'], '/{review}', [ReviewController::class, 'update']);
            Route::delete('/{review}', [ReviewController::class, 'destroy']);
        });
        Route::prefix('cart')->group(function (): void {
            Route::get('/count', [CartController::class, 'count']);
            Route::delete('/clear', [CartController::class, 'clear']);
            Route::get('/', [CartController::class, 'index']);
            Route::post('/', [CartController::class, 'store']);
            Route::patch('/{cart}', [CartController::class, 'update']);
            Route::delete('/{cart}', [CartController::class, 'destroy']);
        });
        Route::prefix('orders')->group(function (): void {
            Route::get('/', [OrderController::class, 'index']);
            Route::post('/', [OrderController::class, 'store']);
            Route::get('/{order}', [OrderController::class, 'show']);
            Route::delete('/{order}', [OrderController::class, 'destroy']);
            Route::patch('/{order}/status', [OrderController::class, 'updateStatus']);
        });

        Route::prefix('payments')->group(function (): void {
            Route::get('/', [PaymentController::class, 'index']);
            Route::post('/create-order', [PaymentController::class, 'createOrder']);
            Route::post('/verify', [PaymentController::class, 'verify']);
            Route::get('/{payment}', [PaymentController::class, 'show']);
        });

        Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])
            ->middleware('throttle:6,1');
    });

    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['auth', 'signed', 'throttle:6,1'])
        ->name('verification.verify');
});

<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\GeneralController;
use App\Http\Controllers\Api\PrivateMediaController;
use App\Http\Controllers\Api\Customer\CouponController;
use App\Http\Controllers\Api\Customer\DesignOptionController;
use App\Http\Controllers\Api\Customer\OrderController;
use App\Http\Controllers\Api\Customer\DesignController;
use App\Http\Controllers\Api\Customer\ReviewController;
use App\Http\Controllers\Api\Customer\WalletController;
use App\Http\Controllers\Api\Customer\AddressController;
use App\Http\Controllers\Api\Customer\InvoiceController;
use App\Http\Controllers\Api\Customer\ProfileController;
use App\Http\Controllers\Api\Customer\DeviceTokenController;
use App\Http\Controllers\Api\Customer\NotificationController;

Route::middleware(SetLocale::class)->group(function () {
Route::prefix('v1')->group(function () {

    // Auth Routes 
    Route::prefix('auth')->middleware('throttle:auth_strict')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login',    [AuthController::class, 'login']);
    });

    // Public lookup and showcase endpoints
    Route::get('general/cities', [GeneralController::class, 'cities']);
    Route::get('general/checkout-config', [GeneralController::class, 'checkoutConfig']);
    Route::get('general/sizes', [GeneralController::class, 'sizes']);
    Route::get('shop/showcase-designs', [DesignController::class, 'showcase']);

    // Short-lived signed URLs for private customer design media.
    Route::get('public/media/{media}/download', [PrivateMediaController::class, 'download'])
        ->name('media.download')
        ->middleware(['signed', 'throttle:api']);

    // Public Downloads
    Route::get('public/invoices/{order}/download', [InvoiceController::class, 'downloadPublic'])
        ->name('invoice.download.api.public')
        ->middleware(['signed', 'throttle:api']);
});

Route::prefix('v1')->middleware(['auth:customer', 'throttle:api'])->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
    });

    // Account
    Route::prefix('account')->group(function () {

        // Profile
        Route::get('profile',  [ProfileController::class, 'show'])->middleware('permission:profile.view');
        Route::put('profile',  [ProfileController::class, 'update'])->middleware('permission:profile.update');

        // Wallet
        Route::prefix('wallet')->group(function () {
            Route::get('balance',      [WalletController::class, 'balance'])->middleware('permission:wallet.view_balance');
            Route::get('transactions', [WalletController::class, 'transactions'])->middleware('permission:wallet.view_transactions');
        });

        // Addresses
        Route::apiResource('addresses', AddressController::class)
            ->middlewareFor(['index', 'show'], 'permission:addresses.view_own')
            ->middlewareFor('store', 'permission:addresses.create')
            ->middlewareFor('update', 'permission:addresses.update_own')
            ->middlewareFor('destroy', 'permission:addresses.delete_own');

        // Invoices
        Route::get('invoices/{id}/download', [InvoiceController::class, 'download'])
            ->middleware('permission:invoices.download_own');

        Route::apiResource('invoices', InvoiceController::class)
            ->only(['index', 'show'])
            ->middlewareFor(['index', 'show'], 'permission:invoices.view_own');

        // Notifications
        Route::prefix('notifications')->controller(NotificationController::class)->group(function () {

            Route::get('/', 'index')
                ->name('notifications.index')
                ->middleware('permission:notifications.view_own');

            Route::patch('/read-all', 'readAll')
                ->name('notifications.read-all')
                ->middleware('permission:notifications.manage_own');

            Route::prefix('{id}')->group(function () {
                Route::patch('/read', 'read')
                    ->name('notifications.read')
                    ->middleware('permission:notifications.manage_own');

                Route::delete('/', 'destroy')
                    ->name('notifications.destroy')
                    ->middleware('permission:notifications.manage_own');
            });
        });
    });

    // Shop
    Route::prefix('shop')->group(function () {

        // Public design option catalogue for the authenticated builder
        Route::get('design-options', [DesignOptionController::class, 'index'])
            ->middleware('permission:designs.view');

        // Coupon validation (the service locks the coupon inside a transaction)
        Route::post('coupons/validate', [CouponController::class, 'validate'])
            ->middleware('throttle:10,1');

        // Designs
        Route::post('designs/{design}/clone', [DesignController::class, 'clonePublic'])
            ->middleware('permission:designs.create');
        Route::apiResource('designs', DesignController::class)
            ->middlewareFor(['index', 'show'], 'permission:designs.view')
            ->middlewareFor('store', 'permission:designs.create')
            ->middlewareFor('update', 'permission:designs.update_own')
            ->middlewareFor('destroy', 'permission:designs.delete_own');

        // Orders
        Route::apiResource('orders', OrderController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy'])
            ->middlewareFor('index', 'permission:orders.view_own')
            ->middlewareFor('show', 'permission:orders.track_own')
            ->middlewareFor('store', 'permission:orders.create')
            ->middlewareFor('update', 'permission:orders.reorder_own')
            ->middlewareFor('destroy', 'permission:orders.cancel_own');

        // Reviews
        Route::apiResource('reviews', ReviewController::class)
            ->only(['show', 'store', 'update', 'destroy'])
            ->middlewareFor('show', 'permission:reviews.view_own')
            ->middlewareFor('store', 'permission:reviews.create_own')
            ->middlewareFor('update', 'permission:reviews.update_own')
            ->middlewareFor('destroy', 'permission:reviews.delete_own');
    });

    // FCM Token
    Route::post('/fcm-token', [DeviceTokenController::class, 'store'])
        ->middleware('permission:notifications.manage_device_token');

    Route::delete('/fcm-token', [DeviceTokenController::class, 'destroy'])
        ->middleware('permission:notifications.manage_device_token');
});
});

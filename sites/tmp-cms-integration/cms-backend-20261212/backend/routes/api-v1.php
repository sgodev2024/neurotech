<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Middleware\ApiIdempotency;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::get('storefront/routes', [\App\Http\Controllers\Api\V1\StorefrontController::class, 'routes']);
    Route::get('storefront', [\App\Http\Controllers\Api\V1\StorefrontController::class, 'bootstrap']);
    Route::get('content', [\App\Http\Controllers\Api\V1\StorefrontController::class, 'content']);
    Route::post('products/{product}/view', \App\Http\Controllers\Api\V1\ProductViewController::class)->whereNumber('product')->middleware('throttle:60,1');
    Route::get('products', [CatalogController::class, 'index']);
    Route::get('products/{sku}', [CatalogController::class, 'show']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('categories/{slug}/filters', [CatalogController::class, 'filters']);
    Route::get('brands', [CatalogController::class, 'brands']);
    Route::get('search/suggestions', [CatalogController::class, 'suggestions']);
    Route::post('payments/payos/webhook', PaymentWebhookController::class)->middleware('throttle:30,1');
    // Session + CSRF for this API even when the browser uses a same-origin reverse proxy.
    Route::middleware(['web'])->group(function () {
        Route::get('session', [AccountController::class, 'session']);
        Route::get('cart', [CheckoutController::class, 'cart']);
        Route::post('cart', [CheckoutController::class, 'add']);
        Route::post('cart/preview', [CheckoutController::class, 'cartPreview']);
        Route::match(['patch', 'delete'], 'cart/items/{id}', [CheckoutController::class, 'update']);
        Route::post('checkout/preview', [CheckoutController::class, 'preview']);
        Route::post('orders', [CheckoutController::class, 'store'])->middleware(ApiIdempotency::class);
        Route::get('orders/{id}', [CheckoutController::class, 'order']);
        Route::post('contacts', [LeadController::class, 'contact'])->middleware([ApiIdempotency::class, 'throttle:5,1']);
        Route::post('rfqs', [LeadController::class, 'store'])->middleware([ApiIdempotency::class, 'throttle:10,1']);
        Route::get('rfqs/{id}/quote.pdf', [LeadController::class, 'pdf']);
        Route::post('auth/login', [AccountController::class, 'login'])->middleware('throttle:5,1');
        Route::post('auth/register', [AccountController::class, 'register'])->middleware('throttle:5,1');
        Route::post('auth/forgot-password', [AccountController::class, 'forgot'])->middleware('throttle:3,1');
        Route::post('auth/reset-password', [AccountController::class, 'reset'])->middleware('throttle:5,1');
        Route::middleware(['auth:sanctum'])->group(function () {
            Route::get('me', [AccountController::class, 'me']);
            Route::patch('me', [AccountController::class, 'update']);
            Route::post('auth/logout', [AccountController::class, 'logout']);
            Route::get('me/orders', [AccountController::class, 'orders']);
            Route::get('me/rfqs',[AccountController::class, 'rfqs']);
        });
    });
});

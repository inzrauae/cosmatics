<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

// Rate limits are defined in AppServiceProvider (each endpoint has its own counter per IP).
Route::middleware('throttle:api')->group(function () {
    Route::post('orders', [Api\OrderController::class, 'store'])->middleware('throttle:orders');
    Route::get('orders/{no}', [Api\OrderController::class, 'show'])->middleware('throttle:tracking');
    Route::post('promo', [Api\PromoController::class, 'check'])->middleware('throttle:tracking');

    Route::get('products/{slug}/reviews', [Api\ReviewController::class, 'index']);
    Route::post('products/{slug}/reviews', [Api\ReviewController::class, 'store'])->middleware('throttle:forms');

    Route::post('contact', [Api\ContactController::class, 'message'])->middleware('throttle:forms');
    Route::post('newsletter', [Api\ContactController::class, 'subscribe'])->middleware('throttle:forms');
});

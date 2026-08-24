<?php

use App\Http\Controllers\Api\MidtransNotificationController;
use App\Http\Controllers\Api\ShippingController;
use Illuminate\Support\Facades\Route;

Route::post('/payments/midtrans-notification', [MidtransNotificationController::class, 'notify'])
    ->name('midtrans.notification');

// Alias URL callback Midtrans (stateless webhook, tanpa CSRF).
Route::post('/payments/midtrans/callback', [MidtransNotificationController::class, 'notify'])
    ->name('midtrans.callback');

Route::middleware(['web', 'auth'])->prefix('shipping')->name('shipping.')->group(function () {
    Route::get('/destinations', [ShippingController::class, 'destinations'])->name('destinations');
    Route::post('/cost', [ShippingController::class, 'cost'])->name('cost');
    Route::post('/standard', [ShippingController::class, 'standard'])->name('standard');
    Route::post('/checkout-cost', [ShippingController::class, 'checkoutCost'])->name('checkout-cost');
});

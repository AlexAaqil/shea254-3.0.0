<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\DarajaSTKPushController;
use Modules\Payment\Http\Controllers\PayPalController;
use Modules\Payment\Http\Controllers\PaystackController;
use Modules\Sales\Http\Controllers\SaleController;

Route::middleware('web')->get('user', function (Request $request) {
    return $request->user();
});

Route::get('/paystack/callback', [PaystackController::class, 'handleCallback'])->name('api.paystack.callback');
Route::post('/paystack/webhook', [PaystackController::class, 'handleWebhook'])->name('api.paystack.webhook');

Route::post('/paypal/webhook', [PayPalController::class, 'handleWebhook'])->name('api.paypal.webhook');

Route::post('/daraja/callback', [DarajaSTKPushController::class, 'callback'])->name('api.daraja.callback');

// Polling endpoint for the waiting page
Route::get('/orders/{orderNumber}/status', [SaleController::class, 'status'])->name('api.orders.status');

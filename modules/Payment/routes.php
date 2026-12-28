<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PayPalController;
use Modules\Payment\Http\Controllers\PaystackController;

Route::get('/paystack/callback', [PaystackController::class, 'handleCallback'])->name('paystack.callback');
Route::post('/paystack/webhook', [PaystackController::class, 'handleWebhook'])->name('paystack.webhook');

Route::get('/paypal/capture', [PayPalController::class, 'capturePayment'])->name('paypal.capture');
Route::get('/paypal/cancel', [PayPalController::class, 'cancelPayment'])->name('paypal.cancel');

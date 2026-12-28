<?php

use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\CartController;
use Modules\Sales\Http\Controllers\DashboardController;
use Modules\Sales\Http\Controllers\OrderController;
use Modules\Sales\Http\Controllers\SaleController;

Route::get('cart', [CartController::class, 'index'])->name('cart-page');
Route::post('cart/add', [CartController::class, 'add'])->name('cart.add');
Route::patch('cart/update', [CartController::class, 'update'])->name('cart.update');
Route::delete('cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::delete('cart/clear', [CartController::class, 'clear'])->name('cart.clear');

Route::get('checkout', [SaleController::class, 'checkout'])->name('checkout-page');
Route::post('checkout', [SaleController::class, 'store'])->name('checkout.store');
Route::get('/checkout/waiting', [SaleController::class, 'waiting'])->name('checkout.waiting');
Route::get('/checkout/success', [SaleController::class, 'success'])->name('checkout.success');
Route::post('/checkout/{order}/retry-stk', [SaleController::class, 'requestSTKPush'])->name('checkout.retry-stk');

Route::middleware(['authenticated_user'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('users-orders', [OrderController::class, 'usersOrders'])->name('users-orders.index');
});

Route::middleware(['admin_or_cashier'])->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    Route::post('orders/{order}/retry-payment', [SaleController::class, 'requestSTKPush'])->name('orders.request_stkpush');
});

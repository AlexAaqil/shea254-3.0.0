<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

// Storefront, account and admin routes are registered by each module's service provider.
Route::middleware('guest')->group(function () {
    Route::get('signup', [RegisteredUserController::class, 'create'])->name('signup');
    Route::post('signup', [RegisteredUserController::class, 'store'])->name('signup.store');
});

require __DIR__.'/settings.php';

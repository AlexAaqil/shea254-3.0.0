<?php

use Illuminate\Support\Facades\Route;
use Modules\ContactMessage\Http\Controllers\ContactMessageController;

Route::post('contact', [ContactMessageController::class, 'store'])->name('contact.store');

Route::middleware(['admin_or_cashier'])->group(function () {
    Route::get('contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::get('contact-messages/{message}/edit', [ContactMessageController::class, 'edit'])->name('contact-messages.edit');
    Route::delete('contact-messages/{message}', [ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
});

<?php

use Illuminate\Support\Facades\Route;
use Modules\Delivery\Http\Controllers\DeliveryAreaController;
use Modules\Delivery\Http\Controllers\DeliveryLocationController;

// Public helper endpoints used by checkout.
Route::get('areas/fetch/{location}', [DeliveryAreaController::class, 'areasFetch'])->name('areas.fetch');
Route::get('areas/shipping-cost/{area}', [DeliveryAreaController::class, 'areasShippingCost'])->name('areas.shipping-cost');

Route::middleware(['admin_only'])->group(function () {
    Route::get('delivery-locations', [DeliveryLocationController::class, 'index'])->name('delivery-locations.index');
    Route::get('delivery-locations/create', [DeliveryLocationController::class, 'create'])->name('delivery-locations.create');
    Route::post('delivery-locations', [DeliveryLocationController::class, 'store'])->name('delivery-locations.store');
    Route::get('delivery-locations/{delivery_location}/edit', [DeliveryLocationController::class, 'edit'])->name('delivery-locations.edit');
    Route::put('delivery-locations/{delivery_location}', [DeliveryLocationController::class, 'update'])->name('delivery-locations.update');
    Route::delete('delivery-locations/{delivery_location}', [DeliveryLocationController::class, 'destroy'])->name('delivery-locations.destroy');

    Route::get('delivery-areas', [DeliveryAreaController::class, 'index'])->name('delivery-areas.index');
    Route::get('delivery-areas/create', [DeliveryAreaController::class, 'create'])->name('delivery-areas.create');
    Route::post('delivery-areas', [DeliveryAreaController::class, 'store'])->name('delivery-areas.store');
    Route::get('delivery-areas/{delivery_area}/edit', [DeliveryAreaController::class, 'edit'])->name('delivery-areas.edit');
    Route::put('delivery-areas/{delivery_area}', [DeliveryAreaController::class, 'update'])->name('delivery-areas.update');
    Route::delete('delivery-areas/{delivery_area}', [DeliveryAreaController::class, 'destroy'])->name('delivery-areas.destroy');
});

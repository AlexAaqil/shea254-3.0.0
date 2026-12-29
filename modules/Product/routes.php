<?php

use Illuminate\Support\Facades\Route;
use Modules\Product\Http\Controllers\ProductCategoryController;
use Modules\Product\Http\Controllers\ProductController;
use Modules\Product\Http\Controllers\ProductImageController;
use Modules\Product\Http\Controllers\ProductMeasurementController;
use Modules\Product\Http\Controllers\ProductOfferController;
use Modules\Product\Http\Controllers\ProductReviewController;
use Modules\Product\Http\Controllers\StorefrontController;

// Public storefront routes (kept for route-name compatibility with the legacy app).
Route::get('/', [StorefrontController::class, 'home'])->name('home-page');
Route::get('about', [StorefrontController::class, 'about'])->name('about-page');
Route::get('shop', [StorefrontController::class, 'shop'])->name('shop-page');
Route::get('products/details/{slug}', [StorefrontController::class, 'details'])->name('product-details-page');
Route::get('products/categorized/{category}', [StorefrontController::class, 'categorized'])->name('products-categorized-page');
Route::get('contact', [StorefrontController::class, 'contact'])->name('contact-page');

Route::middleware(['authenticated_user'])->group(function () {
    Route::get('product-reviews/{product}', [StorefrontController::class, 'reviewCreate'])->name('product-reviews.create');
    Route::post('product-reviews/{product}', [StorefrontController::class, 'reviewStore'])->name('product-reviews.store');
});

Route::middleware(['admin_only'])->group(function () {
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('products', [ProductController::class, 'store'])->name('products.store');
    Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('products/{product}/toggle-visibility', [ProductController::class, 'toggleVisibility'])->name('products.toggle-visibility');
    Route::patch('products/{product}/toggle-featured', [ProductController::class, 'toggleFeatured'])->name('products.toggle-featured');

    Route::delete('product-images/delete/{image}', [ProductImageController::class, 'delete'])->name('product-images.delete');

    Route::get('product-categories', [ProductCategoryController::class, 'index'])->name('product-categories.index');
    Route::get('product-categories/create', [ProductCategoryController::class, 'create'])->name('product-categories.create');
    Route::post('product-categories', [ProductCategoryController::class, 'store'])->name('product-categories.store');
    Route::get('product-categories/{product_category}/edit', [ProductCategoryController::class, 'edit'])->name('product-categories.edit');
    Route::put('product-categories/{product_category}', [ProductCategoryController::class, 'update'])->name('product-categories.update');
    Route::delete('product-categories/{product_category}', [ProductCategoryController::class, 'destroy'])->name('product-categories.destroy');

    Route::get('product-measurements', [ProductMeasurementController::class, 'index'])->name('product-measurements.index');
    Route::get('product-measurements/create', [ProductMeasurementController::class, 'create'])->name('product-measurements.create');
    Route::post('product-measurements', [ProductMeasurementController::class, 'store'])->name('product-measurements.store');
    Route::get('product-measurements/{product_measurement}/edit', [ProductMeasurementController::class, 'edit'])->name('product-measurements.edit');
    Route::put('product-measurements/{product_measurement}', [ProductMeasurementController::class, 'update'])->name('product-measurements.update');
    Route::delete('product-measurements/{product_measurement}', [ProductMeasurementController::class, 'destroy'])->name('product-measurements.destroy');

    Route::get('product-reviews', [ProductReviewController::class, 'index'])->name('product-reviews.index');
    Route::get('product-reviews/{product_review}/edit', [ProductReviewController::class, 'edit'])->name('product-reviews.edit');
    Route::put('product-reviews/{product_review}', [ProductReviewController::class, 'update'])->name('product-reviews.update');
    Route::delete('product-reviews/{product_review}', [ProductReviewController::class, 'destroy'])->name('product-reviews.destroy');

    Route::get('product-offers', [ProductOfferController::class, 'index'])->name('product-offers.index');
    Route::put('product-offers', [ProductOfferController::class, 'saveDiscounts'])->name('product-offers.save');
    Route::delete('product-offers', [ProductOfferController::class, 'removeAllDiscounts'])->name('product-offers.remove-all');
});

Route::middleware(['authenticated_user'])->group(function () {
    Route::get('users-reviews', [ProductReviewController::class, 'usersIndex'])->name('users-reviews.index');
});

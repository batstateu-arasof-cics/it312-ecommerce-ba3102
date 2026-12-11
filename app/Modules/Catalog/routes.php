<?php

use App\Modules\Catalog\Http\Controllers\AdminCategoryController;
use App\Modules\Catalog\Http\Controllers\AdminProductController;
use App\Modules\Catalog\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// Catalog team - Product Catalog

Route::get('/products', [ProductController::class, 'index'])->name('catalog.index');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('catalog.show');
Route::get('/categories/{category:slug}', [ProductController::class, 'category'])->name('catalog.category');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // TODO (Catalog team, Must 2): admin products

    // TODO (Catalog team, Must 4): admin categories
});

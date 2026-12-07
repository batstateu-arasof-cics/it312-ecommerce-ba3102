<?php

use App\Modules\Cart\Http\Controllers\CartController;
use App\Modules\Cart\Http\Controllers\CartWishlistController;
use App\Modules\Cart\Http\Middleware\EnsureUserIsCustomer;
use Illuminate\Support\Facades\Route;

// Cart team - Cart & Wishlist

Route::middleware(['auth', EnsureUserIsCustomer::class])->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/wishlist', [CartWishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [CartWishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/items/{item}', [CartWishlistController::class, 'remove'])->name('wishlist.remove');
    Route::post('/wishlist/items/{item}/move-to-cart', [CartWishlistController::class, 'moveToCart'])->name('wishlist.move');
});

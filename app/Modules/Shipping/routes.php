<?php

use App\Modules\Shipping\Http\Controllers\AdminShipmentController;
use App\Modules\Shipping\Http\Controllers\AdminShippingRateController;
use Illuminate\Support\Facades\Route;

// Shipping team - Shipping & Tracking

// TODO (Shipping team): customer tracking page
// Route::middleware('auth')->get('/orders/{order}/tracking', [TrackingController::class, 'show'])->name('shipping.tracking');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('shipping-rates', AdminShippingRateController::class)
        ->except('show')
        ->parameters(['shipping-rates' => 'shippingRate']);

    Route::get('/shipments', [AdminShipmentController::class, 'index'])->name('shipments.index');
    Route::post('/shipments/{shipment}/ship', [AdminShipmentController::class, 'ship'])->name('shipments.ship');
    Route::post('/shipments/{shipment}/deliver', [AdminShipmentController::class, 'deliver'])->name('shipments.deliver');
});

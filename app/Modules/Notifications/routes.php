<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Notifications\Http\Controllers\NotificationLogController;

// Notifications team - Notifications

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/notifications', [NotificationLogController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/resend', [NotificationLogController::class, 'resend'])->name('notifications.resend');
});

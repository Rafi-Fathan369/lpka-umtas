<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware([PrivateSubmissionResponse::class, 'throttle:15,1'])->group(function (): void {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('guest')->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::get('/settings/google/connect', [GoogleAuthController::class, 'redirect'])->middleware(['auth', 'password.confirm'])->name('google.connect');
    Route::middleware(['auth', 'password.confirm'])->group(function (): void {
        Route::get('/auth/google/link', [GoogleAuthController::class, 'review'])->name('google.link');
        Route::post('/auth/google/link', [GoogleAuthController::class, 'link'])->name('google.link.store');
    });
    Route::post('/auth/google/link/cancel', [GoogleAuthController::class, 'cancel'])->middleware('auth')->name('google.link.cancel');
});

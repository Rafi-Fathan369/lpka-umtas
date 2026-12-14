<?php

use App\Http\Controllers\Auth\ProfilePhotoController;
use App\Http\Controllers\Submissions\SigningSettingsController;
use App\Http\Middleware\ConfirmSettingsPassword;
use App\Http\Middleware\PrivateSubmissionResponse;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', Profile::class)->name('profile.edit');
    Route::get('settings/photo', ProfilePhotoController::class)->name('profile.photo');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(PrivateSubmissionResponse::class)->group(function () {
        Route::get('settings/signing', [SigningSettingsController::class, 'index'])->name('signing-settings.index');
        Route::post('settings/signing', [SigningSettingsController::class, 'store'])->middleware('throttle:workflow-decision')->name('signing-settings.store');
        Route::get('settings/signing/assets/{asset}', [SigningSettingsController::class, 'image'])->name('signing-settings.image');
    });
    Route::redirect('settings/appearance', '/settings/profile')->name('appearance.edit');

    Route::livewire('settings/security', Security::class)
        ->middleware([
            ConfirmSettingsPassword::class,
        ])
        ->name('security.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');

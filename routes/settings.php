<?php

use App\Http\Controllers\Auth\ProfilePhotoController;
use App\Http\Middleware\ConfirmSettingsPassword;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', Profile::class)->name('profile.edit');
    Route::get('settings/photo', ProfilePhotoController::class)->name('profile.photo');
});

Route::middleware(['auth', 'verified'])->group(function () {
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

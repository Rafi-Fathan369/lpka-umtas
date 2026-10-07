<?php

use App\Http\Controllers\PublicWebsite\PublicContentController;
use App\Services\PublicWebsite\PublicContentRegistry;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:super_admin'])->prefix('dashboard/konten')->name('public-content.')->group(function (): void {
    Route::get('/{section}', [PublicContentController::class, 'index'])->whereIn('section', PublicContentRegistry::SECTIONS)->name('index');
    Route::get('/{section}/buat', [PublicContentController::class, 'create'])->whereIn('section', PublicContentRegistry::SECTIONS)->name('create');
    Route::post('/{section}', [PublicContentController::class, 'store'])->whereIn('section', PublicContentRegistry::SECTIONS)->name('store');
    Route::get('/{section}/{record}/edit', [PublicContentController::class, 'edit'])->whereIn('section', PublicContentRegistry::SECTIONS)->whereNumber('record')->name('edit');
    Route::put('/{section}/{record}', [PublicContentController::class, 'update'])->whereIn('section', PublicContentRegistry::SECTIONS)->whereNumber('record')->name('update');
    Route::delete('/{section}/{record}', [PublicContentController::class, 'destroy'])->whereIn('section', PublicContentRegistry::SECTIONS)->whereNumber('record')->name('destroy');
});

<?php

use App\Http\Controllers\Integrations\IntegrationController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/integrations')->name('integrations.')->group(function (): void {
    Route::get('/', [IntegrationController::class, 'index'])->name('index');
    Route::get('/logs/{log}', [IntegrationController::class, 'show'])->name('logs.show');
    Route::post('/sync', [IntegrationController::class, 'sync'])->middleware('throttle:integration-sync')->name('sync');
});

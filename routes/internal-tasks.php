<?php

use App\Actions\InternalTasks\TransitionInternalTaskAction;
use App\Http\Controllers\InternalTasks\InternalTaskController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/penugasan')->name('internal-tasks.')->group(function (): void {
    Route::get('/', [InternalTaskController::class, 'index'])->name('index');
    Route::get('/buat', [InternalTaskController::class, 'create'])->name('create');
    Route::post('/', [InternalTaskController::class, 'store'])->middleware('throttle:submission-write')->name('store');
    Route::get('/dokumen/{file}', [InternalTaskController::class, 'download'])->name('files.download');
    Route::get('/{task}', [InternalTaskController::class, 'show'])->name('show');
    Route::post('/{task}/{operation}', [InternalTaskController::class, 'transition'])->whereIn('operation', TransitionInternalTaskAction::OPERATIONS)->middleware('throttle:submission-write')->name('transition');
});

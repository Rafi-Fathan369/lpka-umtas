<?php

use App\Actions\Achievements\TransitionAchievementAction;
use App\Http\Controllers\Achievements\AchievementController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/prestasi')->name('achievements.')->group(function (): void {
    Route::get('/', [AchievementController::class, 'index'])->name('index');
    Route::get('/tambah', [AchievementController::class, 'create'])->name('create');
    Route::get('/mahasiswa', [AchievementController::class, 'students'])->middleware('throttle:60,1')->name('students');
    Route::get('/export', [AchievementController::class, 'export'])->middleware('throttle:report-export')->name('export');
    Route::get('/bukti/{file}', [AchievementController::class, 'file'])->name('file');
    Route::post('/master', [AchievementController::class, 'option'])->middleware('throttle:submission-write')->name('options.store');
    Route::post('/pengaturan/{operation}', [AchievementController::class, 'settings'])->whereIn('operation', ['policy', 'activate', 'period', 'recalculate', 'publication', 'save'])->middleware('throttle:submission-write')->name('settings');
    Route::put('/master/{option}', [AchievementController::class, 'option'])->middleware('throttle:submission-write')->name('options.update');
    Route::post('/', [AchievementController::class, 'store'])->middleware('throttle:submission-write')->name('store');
    Route::get('/{achievement}', [AchievementController::class, 'show'])->withTrashed()->name('show');
    Route::post('/{achievement}/pemulihan/{operation}', [AchievementController::class, 'removal'])->withTrashed()->whereIn('operation', ['delete', 'recover'])->middleware('throttle:submission-write')->name('removal');
    Route::get('/{achievement}/edit', [AchievementController::class, 'edit'])->name('edit');
    Route::put('/{achievement}', [AchievementController::class, 'update'])->middleware('throttle:submission-write')->name('update');
    Route::post('/{achievement}/{operation}', [AchievementController::class, 'transition'])->whereIn('operation', TransitionAchievementAction::OPERATIONS)->middleware('throttle:submission-write')->name('transition');
});

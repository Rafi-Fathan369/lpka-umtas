<?php

use App\Http\Controllers\Submissions\GuestSubmissionController;
use App\Http\Controllers\Submissions\SubmissionController;
use App\Http\Controllers\Submissions\SubmissionFileController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/pengajuan')->name('submissions.')->group(function (): void {
    Route::get('/', [SubmissionController::class, 'index'])->name('index');
    Route::get('/buat', [SubmissionController::class, 'create'])->name('create');
    Route::post('/', [SubmissionController::class, 'store'])->middleware('throttle:submission-write')->name('store');
    Route::get('/dokumen/{file}', [SubmissionFileController::class, 'download'])->name('files.download');
    Route::get('/{submission}', [SubmissionController::class, 'show'])->name('show');
    Route::get('/{submission}/riwayat', [SubmissionController::class, 'history'])->name('history');
    Route::post('/{submission}/kirim', [SubmissionController::class, 'submit'])->middleware('throttle:submission-write')->name('submit');
    Route::post('/{submission}/dokumen', [SubmissionController::class, 'upload'])->middleware('throttle:submission-write')->name('files.store');
    Route::post('/{submission}/catatan', [SubmissionController::class, 'comment'])->middleware('throttle:submission-write')->name('comments.store');
});
Route::middleware(['guest', PrivateSubmissionResponse::class])->prefix('pengajuan')->name('guest-submissions.')->group(function (): void {
    Route::get('/tamu', [GuestSubmissionController::class, 'create'])->name('create');
    Route::post('/tamu', [GuestSubmissionController::class, 'store'])->middleware('throttle:guest-submission')->name('store');
    Route::get('/bukti', [GuestSubmissionController::class, 'receipt'])->name('receipt');
    Route::get('/cek-status', [GuestSubmissionController::class, 'tracking'])->name('tracking');
    Route::post('/cek-status', [GuestSubmissionController::class, 'track'])->middleware('throttle:guest-tracking')->name('track');
});

<?php

use App\Http\Controllers\Correspondence\LetterController;
use App\Http\Controllers\Correspondence\PublicLetterController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivateSubmissionResponse::class)->group(function (): void {
    Route::get('/layanan/kirim-surat', [PublicLetterController::class, 'create'])->name('public.letter-create');
    Route::post('/layanan/kirim-surat', [PublicLetterController::class, 'store'])->middleware('throttle:letter-intake')->name('public.letter-store');
    Route::get('/layanan/tanda-terima-surat', [PublicLetterController::class, 'receipt'])->name('public.letter-receipt');
    Route::get('/layanan/cek-surat', [PublicLetterController::class, 'tracking'])->name('public.letter-tracking');
    Route::post('/layanan/cek-surat', [PublicLetterController::class, 'track'])->middleware('throttle:letter-tracking')->name('public.letter-track');
});
Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/persuratan')->name('correspondence.')->group(function (): void {
    Route::get('/', [LetterController::class, 'index'])->name('index');
    Route::get('/{letter}/agenda', [LetterController::class, 'agenda'])->name('agenda');
    Route::post('/{letter}/agenda', [LetterController::class, 'storeAgenda'])->name('agenda.store');
    Route::post('/{letter}/{operation}', [LetterController::class, 'update'])->whereIn('operation', ['verify', 'classify', 'dispose', 'process', 'handle', 'complete'])->middleware('throttle:workflow-decision')->name('update');
    Route::get('/{letter}', [LetterController::class, 'show'])->name('show');
});

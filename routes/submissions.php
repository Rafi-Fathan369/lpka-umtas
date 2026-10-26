<?php

use App\Http\Controllers\AdministrativeArchive\AdministrativeArchiveController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Submissions\DocumentReviewController;
use App\Http\Controllers\Submissions\GuestSubmissionController;
use App\Http\Controllers\Submissions\SubmissionController;
use App\Http\Controllers\Submissions\SubmissionCoordinationController;
use App\Http\Controllers\Submissions\SubmissionFileController;
use App\Http\Controllers\Submissions\SubmissionOutputController;
use App\Http\Controllers\Submissions\SubmissionWorkflowController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/pengajuan')->group(function (): void {
    // Retired Proposal/LPJ URLs keep a safe landing; no legacy handler is executed.
    Route::get('/{submission}/review/{file}', fn () => to_route('public.services'));
    Route::get('/{submission}/review/{file}/pdf', fn () => abort(410));
    Route::post('/{submission}/review/{file}', fn () => abort(410));
    Route::put('/{submission}/review/{file}/draft', fn () => abort(410));
    Route::get('/proposal-lpj', fn () => to_route(auth()->user()?->hasRole('mahasiswa') ? 'student-services.index' : 'workflow.queue'));
    Route::post('/{submission}/konfirmasi-kegiatan', fn () => abort(410));
    Route::post('/{submission}/lpj', fn () => abort(410));
});
Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/pengajuan')->name('submissions.')->group(function (): void {
    Route::get('/', [SubmissionController::class, 'index'])->name('index');
    Route::get('/buat', [SubmissionController::class, 'create'])->name('create');
    Route::post('/', [SubmissionController::class, 'store'])->middleware('throttle:submission-write')->name('store');
    Route::get('/salinan/{endorsement}', [DocumentReviewController::class, 'download'])->name('endorsed.download');
    Route::get('/{submission}/pemeriksaan-pdf/{file}', [DocumentReviewController::class, 'show'])->name('document-review');
    Route::get('/{submission}/pemeriksaan-pdf/{file}/sumber', [DocumentReviewController::class, 'source'])->name('document-review.source');
    Route::post('/{submission}/pemeriksaan-pdf/{file}', [DocumentReviewController::class, 'store'])->middleware('throttle:workflow-decision')->name('document-review.store');
    Route::post('/{submission}/pemeriksaan-pdf/{file}/pengesahan', [DocumentReviewController::class, 'endorse'])->middleware('throttle:workflow-decision')->name('document-review.endorse');
    Route::get('/dokumen/{file}', [SubmissionFileController::class, 'download'])->name('files.download');
    Route::get('/dokumen-terbit/{output}', [SubmissionOutputController::class, 'download'])->name('outputs.download');
    Route::put('/dokumen-terbit/{output}/rilis', [SubmissionOutputController::class, 'release'])->middleware('throttle:submission-write')->name('outputs.release');
    Route::get('/{submission}', [SubmissionController::class, 'show'])->name('show');
    Route::get('/{submission}/riwayat', [SubmissionController::class, 'history'])->name('history');
    Route::post('/{submission}/kirim', [SubmissionController::class, 'submit'])->middleware('throttle:submission-write')->name('submit');
    Route::post('/{submission}/dokumen', [SubmissionController::class, 'upload'])->middleware('throttle:submission-write')->name('files.store');
    Route::put('/{submission}/metadata', [SubmissionController::class, 'metadata'])->middleware('throttle:submission-write')->name('metadata');
    Route::post('/{submission}/dokumen-terbit', [SubmissionOutputController::class, 'store'])->middleware('throttle:submission-write')->name('outputs.store');
    Route::post('/{submission}/catatan', [SubmissionController::class, 'comment'])->middleware('throttle:submission-write')->name('comments.store');
});
Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard')->group(function (): void {
    Route::get('/workflow/tindak-lanjut', fn () => to_route('public.services'));
    Route::put('/workflow/tindak-lanjut/{task}', fn () => abort(410));
    Route::get('/pengaturan-pengajuan', [SubmissionCoordinationController::class, 'settings'])->name('submission-settings');
    Route::post('/pengaturan-pengajuan', [SubmissionCoordinationController::class, 'saveSettings'])->middleware('throttle:workflow-decision')->name('submission-settings.store');
    Route::get('/arsip-administrasi', [AdministrativeArchiveController::class, 'index'])->name('administrative-archive.index');
    Route::get('/arsip-administrasi/{entry}/dokumen', [AdministrativeArchiveController::class, 'download'])->name('administrative-archive.download');
    Route::put('/arsip-administrasi/{entry}', [AdministrativeArchiveController::class, 'update'])->name('administrative-archive.update');
    Route::get('/workflow', fn () => to_route('workflow.queue'));
    Route::get('/pemeriksaan-layanan', [SubmissionWorkflowController::class, 'index'])->name('workflow.queue');
    Route::post('/workflow/{submission}/verifikasi', [SubmissionWorkflowController::class, 'verify'])->middleware('throttle:workflow-decision')->name('workflow.verify');
    Route::post('/workflow/{submission}/keputusan', [SubmissionWorkflowController::class, 'decide'])->middleware('throttle:workflow-decision')->name('workflow.decide');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/buka', [NotificationController::class, 'open'])->middleware('throttle:workflow-decision')->name('notifications.open');
});
Route::middleware(['guest', PrivateSubmissionResponse::class])->prefix('pengajuan')->name('guest-submissions.')->group(function (): void {
    Route::get('/tamu', [GuestSubmissionController::class, 'create'])->name('create');
    Route::post('/tamu', [GuestSubmissionController::class, 'store'])->middleware('throttle:guest-submission')->name('store');
    Route::get('/bukti', [GuestSubmissionController::class, 'receipt'])->name('receipt');
});
Route::middleware(PrivateSubmissionResponse::class)->prefix('pengajuan')->name('guest-submissions.')->group(function (): void {
    Route::get('/cek-status', [GuestSubmissionController::class, 'tracking'])->name('tracking');
    Route::post('/cek-status', [GuestSubmissionController::class, 'track'])->middleware('throttle:guest-tracking')->name('track');
});

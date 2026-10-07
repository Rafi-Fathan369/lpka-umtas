<?php

use App\Http\Controllers\Reporting\AuditController;
use App\Http\Controllers\Reporting\ReportArchiveController;
use App\Http\Controllers\Reporting\ReportTypeController;
use App\Http\Controllers\Reporting\SystemReportController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard')->group(function (): void {
    Route::get('/reports', [SystemReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [SystemReportController::class, 'export'])->middleware('throttle:report-export')->name('reports.export');
    Route::prefix('reports/archive')->name('report-archives.')->group(function (): void {
        Route::get('/', [ReportArchiveController::class, 'index'])->name('index');
        Route::get('/create', [ReportArchiveController::class, 'create'])->name('create');
        Route::post('/', [ReportArchiveController::class, 'store'])->name('store');
        Route::get('/files/{file}', [ReportArchiveController::class, 'download'])->name('download');
        Route::get('/{archive}', [ReportArchiveController::class, 'show'])->name('show');
        Route::get('/{archive}/edit', [ReportArchiveController::class, 'edit'])->name('edit');
        Route::put('/{archive}', [ReportArchiveController::class, 'update'])->name('update');
        Route::post('/{archive}/file', [ReportArchiveController::class, 'replace'])->name('replace');
    });
    Route::get('/reports/types', [ReportTypeController::class, 'index'])->name('report-types.index');
    Route::post('/reports/types', [ReportTypeController::class, 'store'])->name('report-types.store');
    Route::put('/reports/types/{type}', [ReportTypeController::class, 'update'])->name('report-types.update');
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});

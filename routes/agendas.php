<?php

use App\Http\Controllers\Agendas\AgendaController;
use App\Http\Controllers\Agendas\AgendaFileController;
use App\Http\Controllers\Agendas\PublicAgendaController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::get('/agenda', [PublicAgendaController::class, 'index'])->name('public.agendas');
Route::get('/agenda/{agenda}/lampiran', [AgendaFileController::class, 'publicDownload'])->whereNumber('agenda')->name('public.agenda-attachment');
Route::get('/agenda/{agenda}', [PublicAgendaController::class, 'show'])->whereNumber('agenda')->name('public.agenda');

Route::middleware(['auth', 'verified', PrivateSubmissionResponse::class])->prefix('dashboard/agenda')->name('agendas.')->group(function (): void {
    Route::get('/', [AgendaController::class, 'index'])->name('index');
    Route::get('/create', [AgendaController::class, 'create'])->name('create');
    Route::post('/', [AgendaController::class, 'store'])->name('store');
    Route::get('/lampiran/{file}', [AgendaFileController::class, 'download'])->name('files.download');
    Route::get('/{agenda}/edit', [AgendaController::class, 'edit'])->name('edit');
    Route::put('/{agenda}', [AgendaController::class, 'update'])->name('update');
    Route::post('/{agenda}/lampiran', [AgendaController::class, 'replace'])->name('files.store');
    Route::put('/{agenda}/lampiran/publikasi', [AgendaController::class, 'publish'])->name('attachment.publish');
    Route::delete('/{agenda}', [AgendaController::class, 'destroy'])->name('destroy');
    Route::get('/{agenda}', [AgendaController::class, 'show'])->name('show');
});

<?php

use App\Http\Controllers\Questionnaires\PublicQuestionnaireController;
use App\Http\Controllers\Questionnaires\QuestionnaireManagementController;
use App\Http\Middleware\PrivateQuestionnaireResponse;
use Illuminate\Support\Facades\Route;

Route::get('/kuesioner', [PublicQuestionnaireController::class, 'index'])->name('public.questionnaires');
Route::middleware(PrivateQuestionnaireResponse::class)->group(function (): void {
    Route::get('/kuesioner/terkirim', [PublicQuestionnaireController::class, 'receipt'])->name('public.questionnaire-receipt');
    Route::get('/kuesioner/{questionnaire:slug}', [PublicQuestionnaireController::class, 'show'])->name('public.questionnaire');
    Route::post('/kuesioner/{questionnaire:slug}', [PublicQuestionnaireController::class, 'store'])->middleware('throttle:questionnaire-response')->name('public.questionnaire-submit');
});

Route::middleware(['auth', 'verified', 'role:super_admin', PrivateQuestionnaireResponse::class])->prefix('dashboard/kuesioner')->name('questionnaires.')->scopeBindings()->group(function (): void {
    Route::get('/', [QuestionnaireManagementController::class, 'index'])->name('index');
    Route::get('/buat', [QuestionnaireManagementController::class, 'create'])->name('create');
    Route::post('/', [QuestionnaireManagementController::class, 'store'])->name('store');
    Route::get('/{questionnaire}/edit', [QuestionnaireManagementController::class, 'edit'])->name('edit');
    Route::put('/{questionnaire}', [QuestionnaireManagementController::class, 'update'])->name('update');
    Route::get('/{questionnaire}/hasil', [QuestionnaireManagementController::class, 'results'])->name('results');
    Route::post('/{questionnaire}/pertanyaan', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'add-question')->name('questions.store');
    Route::put('/{questionnaire}/pertanyaan/urutan', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'reorder-questions')->name('questions.reorder');
    Route::put('/{questionnaire}/pertanyaan/{question}', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'update-question')->name('questions.update');
    Route::delete('/{questionnaire}/pertanyaan/{question}', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'delete-question')->name('questions.destroy');
    Route::post('/{questionnaire}/pertanyaan/{question}/pilihan', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'add-option')->name('options.store');
    Route::put('/{questionnaire}/pertanyaan/{question}/pilihan/urutan', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'reorder-options')->name('options.reorder');
    Route::put('/{questionnaire}/pertanyaan/{question}/pilihan/{option}', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'update-option')->name('options.update');
    Route::delete('/{questionnaire}/pertanyaan/{question}/pilihan/{option}', [QuestionnaireManagementController::class, 'builder'])->defaults('operation', 'delete-option')->name('options.destroy');
});

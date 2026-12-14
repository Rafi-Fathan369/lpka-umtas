<?php

use App\Http\Controllers\Ai\AchievementAiController;
use App\Http\Controllers\Ai\AiAssistantController;
use App\Http\Controllers\Ai\AiManagementController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivateSubmissionResponse::class)->group(function (): void {
    Route::get('/asisten', [AiAssistantController::class, 'publicIndex'])->name('ai.public');
    Route::get('/asisten/panel', [AiAssistantController::class, 'panel'])->name('ai.panel');
    Route::post('/asisten', [AiAssistantController::class, 'answer'])->middleware('throttle:ai-public')->name('ai.public.answer');
    Route::middleware(['auth', 'verified'])->prefix('dashboard')->group(function (): void {
        Route::get('/analisis-prestasi', [AchievementAiController::class, 'page'])->name('ai.achievements.page');
        Route::get('/prestasi/asisten/panel', [AchievementAiController::class, 'panel'])->name('ai.achievements.panel');
        Route::post('/prestasi/asisten', [AchievementAiController::class, 'answer'])->middleware('throttle:ai-report')->name('ai.achievements.answer');
        Route::get('/assistant', [AiAssistantController::class, 'index'])->name('ai.assistant');
        Route::post('/assistant', [AiAssistantController::class, 'answer'])->middleware('throttle:ai-assistant')->name('ai.answer');
        Route::post('/assistant/documents/{file}', [AiAssistantController::class, 'document'])->middleware('throttle:ai-document')->name('ai.document');
        Route::post('/assistant/reports', [AiAssistantController::class, 'report'])->middleware('throttle:ai-report')->name('ai.report');
        Route::post('/assistant/questionnaires/{questionnaire}', [AiAssistantController::class, 'questionnaire'])->middleware('throttle:ai-report')->name('ai.questionnaire');
        Route::get('/ai', [AiManagementController::class, 'index'])->name('ai.management');
        Route::put('/ai/configuration', [AiManagementController::class, 'configuration'])->middleware('throttle:ai-management')->name('ai.configuration');
        Route::post('/ai/check', [AiManagementController::class, 'check'])->middleware('throttle:ai-management')->name('ai.check');
        Route::post('/ai/sources', [AiManagementController::class, 'save'])->middleware('throttle:ai-management')->name('ai.sources.store');
        Route::put('/ai/sources/{source}', [AiManagementController::class, 'save'])->middleware('throttle:ai-management')->name('ai.sources.update');
    });
});

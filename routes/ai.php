<?php

use App\Http\Controllers\Ai\AiAssistantController;
use App\Http\Controllers\Ai\AiManagementController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivateSubmissionResponse::class)->group(function (): void {
    Route::get('/asisten', [AiAssistantController::class, 'publicIndex'])->name('ai.public');
    Route::post('/asisten', [AiAssistantController::class, 'answer'])->middleware('throttle:ai-public')->name('ai.public.answer');
    Route::middleware(['auth', 'verified'])->prefix('dashboard')->group(function (): void {
        Route::get('/assistant', [AiAssistantController::class, 'index'])->name('ai.assistant');
        Route::post('/assistant', [AiAssistantController::class, 'answer'])->middleware('throttle:ai-assistant')->name('ai.answer');
        Route::post('/assistant/documents/{file}', [AiAssistantController::class, 'document'])->middleware('throttle:ai-document')->name('ai.document');
        Route::post('/assistant/reports', [AiAssistantController::class, 'report'])->middleware('throttle:ai-report')->name('ai.report');
        Route::post('/assistant/questionnaires/{questionnaire}', [AiAssistantController::class, 'questionnaire'])->middleware('throttle:ai-report')->name('ai.questionnaire');
        Route::get('/ai', [AiManagementController::class, 'index'])->name('ai.management');
        Route::post('/ai/sources', [AiManagementController::class, 'save'])->middleware('throttle:ai-management')->name('ai.sources.store');
        Route::put('/ai/sources/{source}', [AiManagementController::class, 'save'])->middleware('throttle:ai-management')->name('ai.sources.update');
    });
});

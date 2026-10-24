<?php

use App\Http\Controllers\ServiceMaster\OperationalServiceSetupController;
use App\Http\Controllers\ServiceMaster\ServicePhotoController;
use App\Http\Controllers\ServiceMaster\ServiceRequirementController;
use App\Http\Controllers\ServiceMaster\ServiceTypeController;
use App\Http\Controllers\ServiceMaster\ServiceWorkflowStepController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:super_admin', 'permission:manage-services'])
    ->prefix('dashboard/layanan')->group(function (): void {
        Route::get('/profil/lpj/buat', fn () => to_route('services.index'));
        Route::post('/profil/lpj', fn () => abort(410));
    });

Route::middleware(['auth', 'verified', 'role:super_admin', 'permission:manage-services'])
    ->prefix('dashboard/layanan')->name('services.')->scopeBindings()->group(function () {
        Route::get('/operasional-v2', [OperationalServiceSetupController::class, 'index'])->name('operational-setup');
        Route::post('/operasional-v2', [OperationalServiceSetupController::class, 'store'])->name('operational-setup.store');
        Route::get('/profil/{profile}/buat', [OperationalServiceSetupController::class, 'profile'])->whereIn('profile', ['sk', 'correspondence'])->name('profiles.create');
        Route::post('/profil/{profile}', [OperationalServiceSetupController::class, 'setupProfile'])->whereIn('profile', ['sk', 'correspondence'])->middleware('throttle:submission-write')->name('profiles.store');
        Route::get('/', [ServiceTypeController::class, 'index'])->name('index');
        Route::get('/buat', [ServiceTypeController::class, 'create'])->name('create');
        Route::post('/', [ServiceTypeController::class, 'store'])->name('store');
        Route::get('/{serviceType}/edit', [ServiceTypeController::class, 'edit'])->name('edit');
        Route::put('/{serviceType}', [ServiceTypeController::class, 'update'])->name('update');
        Route::post('/{serviceType}/foto', [ServicePhotoController::class, 'update'])->middleware('throttle:submission-write')->name('photo.update');
        Route::get('/{serviceType}/foto', [ServicePhotoController::class, 'preview'])->name('photo.preview');
        Route::post('/{serviceType}/status/{operation}', [ServiceTypeController::class, 'lifecycle'])->whereIn('operation', ['deactivate', 'archive', 'reactivate', 'delete'])->middleware('throttle:submission-write')->name('lifecycle');

        Route::get('/{serviceType}/persyaratan/buat', [ServiceRequirementController::class, 'create'])->name('requirements.create');
        Route::post('/{serviceType}/persyaratan', [ServiceRequirementController::class, 'store'])->name('requirements.store');
        Route::get('/{serviceType}/persyaratan/{requirement}/edit', [ServiceRequirementController::class, 'edit'])->name('requirements.edit');
        Route::put('/{serviceType}/persyaratan/{requirement}', [ServiceRequirementController::class, 'update'])->name('requirements.update');
        Route::delete('/{serviceType}/persyaratan/{requirement}', [ServiceRequirementController::class, 'destroy'])->name('requirements.destroy');

        Route::get('/{serviceType}/workflow/buat', [ServiceWorkflowStepController::class, 'create'])->name('workflow.create');
        Route::post('/{serviceType}/workflow', [ServiceWorkflowStepController::class, 'store'])->name('workflow.store');
        Route::get('/{serviceType}/workflow/{workflowStep}/edit', [ServiceWorkflowStepController::class, 'edit'])->name('workflow.edit');
        Route::put('/{serviceType}/workflow/{workflowStep}', [ServiceWorkflowStepController::class, 'update'])->name('workflow.update');
        Route::delete('/{serviceType}/workflow/{workflowStep}', [ServiceWorkflowStepController::class, 'destroy'])->name('workflow.destroy');
    });

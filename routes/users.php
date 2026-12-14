<?php

use App\Http\Controllers\Users\UserManagementController;
use App\Http\Middleware\PrivateSubmissionResponse;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:super_admin', 'permission:manage-users', PrivateSubmissionResponse::class])
    ->prefix('dashboard/pengguna')->name('users.')->group(function (): void {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/buat', [UserManagementController::class, 'create'])->name('create');
        Route::post('/', [UserManagementController::class, 'store'])->middleware('throttle:submission-write')->name('store');
        Route::get('/hak-akses', [UserManagementController::class, 'access'])->name('access');
        Route::put('/hak-akses/{roleName}', [UserManagementController::class, 'permissions'])->whereIn('roleName', AdminAccountGuard::ROLES)->middleware('throttle:submission-write')->name('permissions');
        Route::get('/{user}', [UserManagementController::class, 'show'])->name('show');
        Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])->middleware('throttle:submission-write')->name('update');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->middleware('throttle:submission-write')->name('destroy');
        Route::post('/{user}/role', [UserManagementController::class, 'role'])->middleware('throttle:submission-write')->name('role');
        Route::post('/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->middleware('throttle:6,1')->name('reset-password');
    });

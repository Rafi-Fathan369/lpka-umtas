<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentServiceController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

require __DIR__.'/correspondence.php';
require __DIR__.'/public-website.php';

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware(PrivateSubmissionResponse::class)->name('dashboard');
    Route::get('dashboard/layanan-lpka', StudentServiceController::class)->middleware(PrivateSubmissionResponse::class)->name('student-services.index');
    Route::get('dashboard/layanan-lpka/{slug}', [StudentServiceController::class, 'show'])->middleware(PrivateSubmissionResponse::class)->name('student-services.show');
    Route::get('dashboard/administrasi', AdministrationController::class)->middleware(PrivateSubmissionResponse::class)->name('administration.index');
});

require __DIR__.'/settings.php';
require __DIR__.'/google-auth.php';

require __DIR__.'/service-master.php';
require __DIR__.'/users.php';
require __DIR__.'/submissions.php';
require __DIR__.'/internal-tasks.php';
require __DIR__.'/achievements.php';
require __DIR__.'/public-content.php';
require __DIR__.'/questionnaires.php';
require __DIR__.'/reporting.php';
require __DIR__.'/agendas.php';
require __DIR__.'/integrations.php';
require __DIR__.'/ai.php';

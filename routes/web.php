<?php

use App\Http\Controllers\DashboardController;
use App\Http\Middleware\PrivateSubmissionResponse;
use Illuminate\Support\Facades\Route;

require __DIR__.'/correspondence.php';
require __DIR__.'/public-website.php';

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware(PrivateSubmissionResponse::class)->name('dashboard');
});

require __DIR__.'/settings.php';

require __DIR__.'/service-master.php';
require __DIR__.'/submissions.php';
require __DIR__.'/internal-tasks.php';
require __DIR__.'/public-content.php';
require __DIR__.'/questionnaires.php';
require __DIR__.'/reporting.php';
require __DIR__.'/agendas.php';
require __DIR__.'/integrations.php';
require __DIR__.'/ai.php';

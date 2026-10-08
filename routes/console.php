<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// OS scheduling and writer quiescence are operator prerequisites, never installed by the app.
if (config('backup.schedule_enabled') && config('backup.writers_quiesced')) {
    $at = config('backup.schedule_at');
    if (is_string($at) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $at)) {
        Schedule::command('lpka:backup --quiesced')->dailyAt($at)->timezone('Asia/Jakarta')->name('lpka-managed-backup')->withoutOverlapping(1440)->onOneServer();
    }
}

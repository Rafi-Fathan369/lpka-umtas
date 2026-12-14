<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupFailure;
use App\Services\Backup\ManagedBackup;
use Illuminate\Console\Command;
use Throwable;

class CreateBackupCommand extends Command
{
    protected $signature = 'lpka:backup {--quiesced : All queue/CLI/external writers are paused and drained}';

    protected $description = 'Create and verify a protected database and authoritative-upload backup';

    public function handle(ManagedBackup $backup): int
    {
        try {
            $result = $backup->create((bool) $this->option('quiesced'));
            $this->info('Backup COMPLETE: '.$result['id']);
            $this->line('Tables: '.count($result['tables']).'; domains: '.count($result['domains']));

            return self::SUCCESS;
        } catch (BackupFailure $exception) {
            $this->error($exception->getMessage());
        } catch (Throwable) {
            $this->error('Backup failed. No raw database or process errors are displayed.');
        }

        return self::FAILURE;
    }
}

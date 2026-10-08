<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupFailure;
use App\Services\Backup\ManagedBackup;
use Illuminate\Console\Command;
use Throwable;

class RestoreBackupCheckCommand extends Command
{
    protected $signature = 'lpka:backup-restore-check {id : Verified managed backup ID} {--database= : New isolated lpka_restore_ database} {--quiesced : All other writers are paused and drained}';

    protected $description = 'Rehearse recovery into a NEW isolated database and protected file directory';

    public function handle(ManagedBackup $backup): int
    {
        try {
            $result = $backup->restoreCheck((string) $this->argument('id'), (string) $this->option('database'), (bool) $this->option('quiesced'));
            $this->info('Restore VERIFIED: '.$result['backup_id']);
            $this->line('Tables: '.$result['tables'].'; rows: '.$result['rows'].'; live data/files unchanged.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $backup->failureAudit('BACKUP_RESTORE_FAILED');
            $this->error($exception instanceof BackupFailure ? $exception->getMessage() : 'Restore validation failed. Isolated artifacts are retained for operator inspection.');
        }

        return self::FAILURE;
    }
}

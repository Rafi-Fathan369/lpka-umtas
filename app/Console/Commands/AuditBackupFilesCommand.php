<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupFileReferences;
use App\Services\Backup\BackupFilesystem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AuditBackupFilesCommand extends Command
{
    protected $signature = 'lpka:files-audit';

    protected $description = 'Read-only counts of referenced, missing and unreferenced authoritative files';

    public function handle(BackupFilesystem $files, BackupFileReferences $references): int
    {
        try {
            $domains = $files->roots();
            $inventories = [];
            foreach ($domains as $domain => $settings) {
                $inventories[$domain] = $files->inventory($settings['root']);
            }
            $report = $references->audit(DB::connection(), $domains, $inventories);
            $rows = [];
            foreach ($report as $domain => $totals) {
                $rows[] = [$domain, ...array_values($totals)];
            }
            $this->table(['Domain', 'Referenced', 'Missing', 'Invalid', 'Size mismatch', 'Unreferenced (retained)'], $rows);
            $references->assertComplete($report);

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('File audit found an incomplete or unsupported storage configuration. No files were changed.');

            return self::FAILURE;
        }
    }
}

<?php

namespace App\Services\Backup;

use App\Services\Audit\AuditRecorder;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class ManagedBackup
{
    public function __construct(private BackupFilesystem $files, private BackupDatabase $database, private BackupManifest $manifest, private BackupFileReferences $references, private AuditRecorder $audit, private Application $app) {}

    /** @return array<string, mixed> */
    public function create(bool $quiesced): array
    {
        return $this->locked(fn (string $root): array => $this->maintenance($quiesced, function () use ($root): array {
            $connection = $this->database->source();
            $this->database->executable('mysqldump');
            $this->audit->record('BACKUP_STARTED');
            $id = 'lpka-'.gmdate('Ymd\THis\Z').'-'.bin2hex(random_bytes(6));
            $partial = $root.'/.partial-'.$id;
            $published = false;
            try {
                $this->files->directory($partial);
                $this->files->directory($partial.'/files');
                $before = $this->database->snapshot($connection);
                $domains = $this->files->roots();
                $inventories = [];
                $required = 0;
                foreach ($domains as $domain => $settings) {
                    $inventories[$domain] = $this->files->inventory($settings['root']);
                    $required += array_sum(array_column($inventories[$domain], 'size'));
                }
                $references = $this->references->audit($connection, $domains, $inventories);
                $this->references->assertComplete($references);
                $this->files->assertSpace($root, $required + $this->database->estimatedBytes($connection));
                $this->database->dump($connection, $partial);
                $storedDomains = [];
                foreach ($domains as $domain => $settings) {
                    $this->files->assertSpace($root, array_sum(array_column($inventories[$domain], 'size')));
                    $this->files->copy($settings['root'], $partial.'/files/'.$domain, $inventories[$domain]);
                    $storedDomains[$domain] = ['disks' => $settings['disks'], 'source_existed' => is_dir($settings['root']), 'files' => $inventories[$domain]];
                }
                if ($before !== $this->database->snapshot($connection)) {
                    throw new BackupFailure('Database changed during backup; generation was rejected.');
                }
                foreach ($domains as $domain => $settings) {
                    if ($inventories[$domain] !== $this->files->inventory($settings['root'])) {
                        throw new BackupFailure('Uploads changed during backup; generation was rejected.');
                    }
                }
                $this->files->assertSpace($root, 0);
                $manifest = ['format' => 2, 'owner' => BackupFilesystem::OWNER, 'id' => $id, 'status' => 'COMPLETE', 'created_at' => gmdate('c'), 'environment' => $this->app->environment(), 'consistency' => 'maintenance-and-operator-quiesced-with-before-after-checks', 'database' => $this->files->fingerprint($partial.'/database.sql'), 'tables' => $before, 'domains' => $storedDomains, 'references' => $references];
                $this->files->write($partial.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
                $this->files->write($partial.'/manifest.sha256', $this->files->fingerprint($partial.'/manifest.json')['sha256']."\n");
                if (! rename($partial, $root.'/'.$id)) {
                    throw new BackupFailure('Cannot publish the completed backup generation.');
                }
                $published = true;
                $this->manifest->verify($root, $id);
                $this->audit->record('BACKUP_COMPLETED');
                $removed = $this->retain($root, $id);
                Log::info('Managed backup completed.', ['backup_id' => $id, 'removed_generations' => $removed]);

                return $manifest + ['removed_generations' => $removed];
            } catch (Throwable $exception) {
                if (! $published && is_dir($partial)) {
                    $this->files->removeChild($root, $partial);
                }
                $this->failureAudit('BACKUP_FAILED');
                if ($exception instanceof BackupFailure) {
                    throw $exception;
                }
                throw new BackupFailure('Backup operation failed; retained artifacts need operator inspection.');
            }
        }));
    }

    public function failureAudit(string $event): void
    {
        Log::warning('Managed backup operation failed.', ['event' => $event]);
        try {
            $this->audit->record($event);
        } catch (Throwable) {
            Log::warning('Managed backup audit could not be stored.');
        }
    }

    /** @template T
     * @param  Closure(string): T  $operation
     * @return T
     */
    public function locked(Closure $operation): mixed
    {
        if (! $this->app->runningInConsole()) {
            throw new BackupFailure('Backup operations are console-only.');
        }
        $root = $this->files->destination();
        if (is_link($root.'/.backup.lock')) {
            throw new BackupFailure('Backup lock must not be a symbolic link.');
        }
        $lock = fopen($root.'/.backup.lock', 'c');
        if ($lock === false) {
            throw new BackupFailure('Cannot open the protected backup lock.');
        }
        $acquired = false;
        try {
            $this->files->protect($root.'/.backup.lock');
            $acquired = flock($lock, LOCK_EX | LOCK_NB);
            if (! $acquired) {
                throw new BackupFailure('Another backup operation holds the destination lock.');
            }

            return $operation($root);
        } finally {
            if ($acquired) {
                flock($lock, LOCK_UN);
            }
            fclose($lock);
        }
    }

    /** @template T
     * @param  Closure(): T  $operation
     * @return T
     */
    private function maintenance(bool $quiesced, Closure $operation): mixed
    {
        if (! $quiesced) {
            throw new BackupFailure('Pause and drain all other writers, then acknowledge --quiesced.');
        }
        $owned = ! $this->app->maintenanceMode()->active();
        try {
            if ($owned && Artisan::call('down', ['--retry' => 60]) !== 0) {
                throw new BackupFailure('Cannot enter maintenance mode.');
            }

            return $operation();
        } finally {
            if ($owned && $this->app->maintenanceMode()->active()) {
                Artisan::call('up');
            }
        }
    }

    public function retain(string $root, string $newest): int
    {
        $this->manifest->verify($root, $newest);
        $keep = max(1, (int) config('backup.retention_count'));
        $valid = [];
        foreach (glob($root.'/lpka-*', GLOB_ONLYDIR) ?: [] as $path) {
            $id = basename($path);
            try {
                $this->manifest->verify($root, $id);
                $valid[] = $id;
            } catch (BackupFailure) {
                // Historical, invalid, symlinked, tampered and unknown artifacts are never deleted.
            }
        }
        rsort($valid);
        $others = array_values(array_diff($valid, [$newest]));
        $remove = array_slice($others, $keep - 1);
        foreach ($remove as $id) {
            $this->manifest->verify($root, $id);
            $this->files->removeChild($root, $root.'/'.$id);
        }

        return count($remove);
    }

    /** @return array<string, mixed> */
    public function restoreCheck(string $id, string $target, bool $quiesced): array
    {
        return $this->locked(fn (string $root): array => $this->maintenance($quiesced, function () use ($root, $id, $target): array {
            $manifest = $this->manifest->verify($root, $id);
            $source = $this->database->source();
            $liveBefore = $this->database->snapshot($source);
            $domains = $this->files->roots();
            $liveFiles = [];
            foreach ($domains as $domain => $settings) {
                $liveFiles[$domain] = $this->files->inventory($settings['root']);
            }
            $restores = $root.'/restore-checks';
            if (! is_dir($restores)) {
                $this->files->directory($restores);
            }
            $rehearsal = $restores.'/'.$id.'-'.bin2hex(random_bytes(6));
            $this->files->directory($rehearsal);
            $this->files->assertSpace($root, array_sum(array_map(fn ($domain) => array_sum(array_column($domain['files'], 'size')), $manifest['domains'])));
            $restored = $this->database->restore($source, $root.'/'.$id, $target);
            if ($this->database->snapshot($restored) !== $manifest['tables']) {
                throw new BackupFailure('Restored database counts or row checksums do not match.');
            }
            $this->database->assertForeignKeys($restored);
            $restoredDomains = $inventories = [];
            foreach ($manifest['domains'] as $domain => $settings) {
                $this->files->copy($root.'/'.$id.'/files/'.$domain, $rehearsal.'/'.$domain, $settings['files']);
                $restoredDomains[$domain] = ['root' => $rehearsal.'/'.$domain, 'disks' => $settings['disks']];
                $inventories[$domain] = $this->files->inventory($rehearsal.'/'.$domain);
            }
            $references = $this->references->audit($restored, $restoredDomains, $inventories);
            $this->references->assertComplete($references);
            if ($references !== $manifest['references'] || $liveBefore !== $this->database->snapshot($source)) {
                throw new BackupFailure('Restore reference audit or live database preservation failed.');
            }
            foreach ($domains as $domain => $settings) {
                if ($liveFiles[$domain] !== $this->files->inventory($settings['root'])) {
                    throw new BackupFailure('Live files changed during the restore validation.');
                }
            }
            $result = ['backup_id' => $id, 'target_database' => $target, 'status' => 'VERIFIED', 'tables' => count($manifest['tables']), 'rows' => array_sum(array_column($manifest['tables'], 'rows')), 'references' => $references, 'live_database_unchanged' => true, 'live_files_unchanged' => true];
            $this->files->write($rehearsal.'/verification.json', json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
            $this->audit->record('BACKUP_RESTORE_VERIFIED');
            Log::info('Managed backup restore verified.', ['backup_id' => $id]);

            return $result;
        }));
    }
}

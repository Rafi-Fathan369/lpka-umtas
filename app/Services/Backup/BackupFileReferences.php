<?php

namespace App\Services\Backup;

use Illuminate\Database\Connection;

class BackupFileReferences
{
    // Includes ALL retained versions, inactive owners and soft-deleted CMS records.
    public const SOURCES = [
        'submission_files' => ['submissions', ['file_path'], 'file_size'],
        'submission_output_files' => ['submissions', ['file_path'], 'file_size'],
        'report_archive_file_versions' => ['report_archives', ['file_path'], 'file_size'],
        'agenda_file_versions' => ['agenda_attachments', ['file_path'], 'file_size'],
        'downloads' => ['public_downloads', ['file_path'], 'file_size'],
        'posts' => ['public_media', ['thumbnail'], null],
        'organization_members' => ['public_media', ['photo'], null],
        'ormawas' => ['public_media', ['logo'], null],
        'public_site_settings' => ['public_media', ['hero_image', 'greeting_photo', 'structure_image'], null],
    ];

    public function __construct(private BackupFilesystem $files) {}

    /** @param array<string, array{root: string, disks: list<string>}> $domains
     * @param  array<string, array<string, array{size: int, sha256: string}>>  $inventories
     * @return array<string, array{referenced: int, missing: int, invalid: int, size_mismatch: int, unreferenced: int}>
     */
    public function audit(Connection $connection, array $domains, array $inventories): array
    {
        $aliases = $references = $report = [];
        foreach ($domains as $domain => $settings) {
            foreach ($settings['disks'] as $alias) {
                $aliases[$alias] = $domain;
            }
            $references[$domain] = [];
            $report[$domain] = ['referenced' => 0, 'missing' => 0, 'invalid' => 0, 'size_mismatch' => 0, 'unreferenced' => 0];
        }
        $sources = self::SOURCES;
        if ($connection->getSchemaBuilder()->hasTable('signing_assets')) {
            $sources['signing_assets'] = ['submissions', ['file_path'], 'file_size'];
        }
        if ($connection->getSchemaBuilder()->hasTable('submission_document_endorsements')) {
            $sources['submission_document_endorsements'] = ['submissions', ['file_path', 'signature_path', 'stamp_path'], null];
        }
        if ($connection->getSchemaBuilder()->hasTable('achievements') || $connection->getSchemaBuilder()->hasTable('achievement_files')) {
            $sources['achievement_files'] = ['submissions', ['file_path'], 'file_size'];
        }
        // Profile banners are optional for compatibility with older backup generations.
        if ($connection->getSchemaBuilder()->hasColumn('pages', 'banner_image')) {
            $sources['pages'] = ['public_media', ['banner_image'], null];
        }
        if ($connection->getSchemaBuilder()->hasColumn('service_types', 'photo_path')) {
            $sources['service_types'] = ['public_media', ['photo_path'], null];
        }
        if ($connection->getSchemaBuilder()->hasColumn('users', 'avatar_path')) {
            $sources['users'] = ['public_media', ['avatar_path'], null];
        }
        if ($connection->getSchemaBuilder()->hasColumn('public_site_settings', 'services_hero_image')) {
            $sources['public_site_settings'][1][] = 'services_hero_image';
        }
        // Older backup generations predate the optional public division hero.
        if ($connection->getSchemaBuilder()->hasColumn('divisions', 'hero_image')) {
            $sources['divisions'] = ['public_media', ['hero_image'], null];
        }
        // Pre-V2 backups remain recoverable. When the task domain exists, its retained
        // files become authoritative; an absent version table fails the check below.
        if ($connection->getSchemaBuilder()->hasTable('internal_tasks') || $connection->getSchemaBuilder()->hasTable('internal_task_file_versions')) {
            $sources['internal_task_file_versions'] = ['submissions', ['file_path'], 'file_size'];
        }
        foreach ($sources as $table => [$disk, $columns, $sizeColumn]) {
            if (! isset($aliases[$disk]) || ! $connection->getSchemaBuilder()->hasTable($table)) {
                throw new BackupFailure('An authoritative file-reference domain is absent.');
            }
            $domain = $aliases[$disk];
            foreach ($connection->table($table)->select([...$columns, ...($sizeColumn ? [$sizeColumn] : [])])->cursor() as $row) {
                foreach ($columns as $column) {
                    $path = $row->$column;
                    if ($path === null || $path === '') {
                        continue;
                    }
                    if (! is_string($path) || ! $this->files->safeRelative($path)) {
                        $report[$domain]['invalid']++;

                        continue;
                    }
                    $references[$domain][$path] = true;
                    if (! isset($inventories[$domain][$path])) {
                        $report[$domain]['missing']++;
                    } elseif ($sizeColumn && (int) $row->$sizeColumn !== $inventories[$domain][$path]['size']) {
                        $report[$domain]['size_mismatch']++;
                    }
                }
            }
        }
        foreach ($report as $domain => $totals) {
            $report[$domain] = ['referenced' => count($references[$domain]), 'missing' => $totals['missing'], 'invalid' => $totals['invalid'], 'size_mismatch' => $totals['size_mismatch'], 'unreferenced' => count(array_diff_key($inventories[$domain], $references[$domain]))];
        }

        return $report;
    }

    /** @param array<string, array{referenced: int, missing: int, invalid: int, size_mismatch: int, unreferenced: int}> $report */
    public function assertComplete(array $report): void
    {
        foreach ($report as $totals) {
            if ($totals['missing'] || $totals['invalid'] || $totals['size_mismatch']) {
                throw new BackupFailure('Database file references are missing, unsafe or size-inconsistent.');
            }
        }
    }
}

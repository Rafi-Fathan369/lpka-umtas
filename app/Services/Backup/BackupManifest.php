<?php

namespace App\Services\Backup;

class BackupManifest
{
    public function __construct(private BackupFilesystem $files, private BackupDatabase $database) {}

    public function validId(string $id): bool
    {
        return preg_match('/^lpka-\d{8}T\d{6}Z-[a-f0-9]{12}$/', $id) === 1;
    }

    /** @return array<string, mixed> */
    public function verify(string $root, string $id): array
    {
        if (! $this->validId($id)) {
            throw new BackupFailure('Invalid managed backup identifier.');
        }
        $directory = $this->files->canonical($root.'/'.$id);
        if (dirname($directory) !== $this->files->canonical($root)) {
            throw new BackupFailure('Backup identifier does not resolve to an exact managed child.');
        }
        $manifest = $this->files->readJson($directory.'/manifest.json');
        if (($manifest['owner'] ?? null) !== BackupFilesystem::OWNER || ($manifest['id'] ?? null) !== $id || ($manifest['status'] ?? null) !== 'COMPLETE' || ($manifest['format'] ?? null) !== 2 || ! is_array($manifest['domains'] ?? null) || ! is_array($manifest['tables'] ?? null)) {
            throw new BackupFailure('Backup format is unsupported or the managed generation is incomplete.');
        }
        $expectedManifestHash = trim((string) @file_get_contents($directory.'/manifest.sha256'));
        if (! hash_equals($this->files->fingerprint($directory.'/manifest.json')['sha256'], $expectedManifestHash)) {
            throw new BackupFailure('Backup manifest checksum mismatch.');
        }
        if (($manifest['database'] ?? null) !== $this->files->fingerprint($directory.'/database.sql')) {
            throw new BackupFailure('Database dump checksum mismatch.');
        }
        $this->database->validateDump($directory.'/database.sql');
        $expected = ['database.sql', 'manifest.json', 'manifest.sha256'];
        $directories = ['files'];
        foreach ($manifest['domains'] as $domain => $settings) {
            if (! is_string($domain) || ! preg_match('/^[a-z_]+$/', $domain) || ! is_array($settings) || ! is_array($settings['files'] ?? null)) {
                throw new BackupFailure('Invalid managed storage inventory.');
            }
            if (! is_dir($directory.'/files/'.$domain) || $this->files->inventory($directory.'/files/'.$domain) !== $settings['files']) {
                throw new BackupFailure('Backup storage checksum mismatch.');
            }
            foreach (array_keys($settings['files']) as $relative) {
                $expected[] = 'files/'.$domain.'/'.$relative;
                $parent = dirname('files/'.$domain.'/'.$relative);
                while ($parent !== '.') {
                    $directories[] = $parent;
                    $parent = dirname($parent);
                }
            }
            $directories[] = 'files/'.$domain;
        }
        $actual = array_keys($this->files->inventory($directory, false));
        sort($actual);
        sort($expected);
        if ($actual !== $expected) {
            throw new BackupFailure('Unknown files present in the managed generation.');
        }
        $directories = array_values(array_unique($directories));
        sort($directories);
        if ($this->files->directories($directory) !== $directories) {
            throw new BackupFailure('Unknown directories present in the managed generation.');
        }

        return $manifest;
    }
}

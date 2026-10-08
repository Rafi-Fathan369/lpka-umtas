<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Process\Process;

class BackupFilesystem
{
    public const OWNER = 'lpka-managed-backup-v1';

    public function canonical(string $path): string
    {
        $real = realpath($path);
        if ($real === false || is_link($path)) {
            throw new BackupFailure('Path must exist and must not be a symbolic link.');
        }

        return str_replace('\\', '/', $real);
    }

    public function within(string $path, string $root): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if (PHP_OS_FAMILY === 'Windows') {
            $path = strtolower($path);
            $root = strtolower($root);
        }

        return $path === $root || str_starts_with($path, $root.'/');
    }

    /** @return array<string, array{root: string, disks: list<string>}> */
    public function roots(): array
    {
        $roots = [];
        foreach (config('backup.disks', []) as $disk) {
            if (config("filesystems.disks.$disk.driver") !== 'local') {
                throw new BackupFailure('Only configured local storage domains are supported.');
            }
            $path = config("filesystems.disks.$disk.root");
            if (! is_string($path)) {
                throw new BackupFailure('An authoritative storage root is unconfigured.');
            }
            // Laravel creates empty upload roots lazily. Missing empty roots are recorded, not created.
            $root = is_dir($path) ? $this->canonical($path) : $this->canonical(dirname($path)).'/'.basename($path);
            if (file_exists($path) && ! is_dir($path)) {
                throw new BackupFailure('An authoritative storage root is not a directory.');
            }
            if ($this->within($root, public_path())) {
                throw new BackupFailure('Authoritative roots must be outside the public directory.');
            }
            $key = PHP_OS_FAMILY === 'Windows' ? strtolower($root) : $root;
            if (! isset($roots[$key])) {
                foreach ($roots as $existing) {
                    if ($this->within($root, $existing['root']) || $this->within($existing['root'], $root)) {
                        throw new BackupFailure('Overlapping storage roots require operator reconciliation.');
                    }
                }
                $roots[$key] = ['root' => $root, 'disks' => []];
            }
            $roots[$key]['disks'][] = $disk;
        }
        $domains = [];
        foreach ($roots as $root) {
            $domains[$root['disks'][0]] = $root;
        }

        return $domains;
    }

    public function destination(): string
    {
        $path = config('backup.destination');
        if (! is_string($path) || ! preg_match('~^(?:[A-Za-z]:[/\\\\]|/)~', $path) || str_contains($path, '..')) {
            throw new BackupFailure('Configure an absolute protected backup destination.');
        }
        $parent = $this->canonical(dirname($path));
        $candidate = $parent.'/'.basename($path);
        foreach ([base_path(), public_path(), ...array_column($this->roots(), 'root')] as $forbidden) {
            if ($this->within($candidate, $forbidden) || $this->within($forbidden, $candidate)) {
                throw new BackupFailure('Backup destination overlaps the repository or application storage.');
            }
        }
        if (file_exists($candidate)) {
            $candidate = $this->canonical($candidate);
            if (is_link($candidate.'/.lpka-backup-owner') || ! is_file($candidate.'/.lpka-backup-owner') || trim((string) file_get_contents($candidate.'/.lpka-backup-owner')) !== self::OWNER) {
                throw new BackupFailure('Destination is not an application-managed backup directory.');
            }
        } else {
            $this->directory($candidate);
            $this->write($candidate.'/.lpka-backup-owner', self::OWNER);
        }

        return $candidate;
    }

    public function directory(string $path): void
    {
        if (file_exists($path) || ! mkdir($path, 0700)) {
            throw new BackupFailure('Cannot create an exclusive protected directory.');
        }
        $this->protect($path);
    }

    public function protect(string $path): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            if (! chmod($path, is_dir($path) ? 0700 : 0600)) {
                throw new BackupFailure('Cannot restrict backup permissions.');
            }

            return;
        }
        $system = getenv('SystemRoot').'/System32/';
        $identity = new Process([$system.'whoami.exe', '/user', '/fo', 'csv', '/nh']);
        $identity->run();
        if (! $identity->isSuccessful() || ! preg_match('/S-1-[0-9-]+/', $identity->getOutput(), $matches)) {
            throw new BackupFailure('Cannot resolve the operating-system backup identity.');
        }
        $acl = new Process([$system.'icacls.exe', str_replace('/', '\\', $path), '/inheritance:r', '/grant:r', '*'.$matches[0].(is_dir($path) ? ':(OI)(CI)F' : ':F')]);
        $acl->run();
        if (! $acl->isSuccessful()) {
            throw new BackupFailure('Cannot restrict backup ACLs.');
        }
    }

    public function write(string $path, string $bytes): void
    {
        if (file_put_contents($path, $bytes) !== strlen($bytes)) {
            throw new BackupFailure('Protected file write failed.');
        }
        $this->protect($path);
    }

    /** @return array{size: int, sha256: string} */
    public function fingerprint(string $path): array
    {
        clearstatcache(true, $path);
        $size = filesize($path);
        $hash = hash_file('sha256', $path);
        if ($size === false || $hash === false) {
            throw new BackupFailure('Cannot checksum an authoritative file.');
        }

        return ['size' => $size, 'sha256' => $hash];
    }

    /** @return array<string, array{size: int, sha256: string}> */
    public function inventory(string $root, bool $uploads = true): array
    {
        if (! file_exists($root)) {
            return [];
        }
        $root = $this->canonical($root);
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $entry) {
            /** @var SplFileInfo $entry */
            if ($entry->isLink() || ! $this->within($this->canonical($entry->getPathname()), $root)) {
                throw new BackupFailure('Symbolic links are forbidden in backup inventories.');
            }
            if (! $entry->isFile() || ($uploads && $entry->getFilename() === '.gitignore')) {
                continue;
            }
            $relative = substr(str_replace('\\', '/', $entry->getPathname()), strlen($root) + 1);
            if (! $this->safeRelative($relative) || ($uploads && preg_match('~(^|/)(?:\.env(?:\..*)?|auth\.json|\.my\.cnf)$|\.(?:sql|cnf|tmp|key)$~i', $relative))) {
                throw new BackupFailure('Unexpected sensitive or temporary file in an upload root.');
            }
            $files[$relative] = $this->fingerprint($entry->getPathname());
        }
        ksort($files);

        return $files;
    }

    public function safeRelative(string $path): bool
    {
        return $path !== '' && ! preg_match('~[\\\\:\x00-\x1f]|^/|(^|/)\.{1,2}(/|$)~', $path);
    }

    /** @return list<string> */
    public function directories(string $root): array
    {
        $root = $this->canonical($root);
        $directories = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $entry) {
            /** @var SplFileInfo $entry */
            if ($entry->isLink()) {
                throw new BackupFailure('Symbolic links are forbidden in managed generations.');
            }
            if ($entry->isDir()) {
                $directories[] = substr(str_replace('\\', '/', $entry->getPathname()), strlen($root) + 1);
            }
        }
        sort($directories);

        return $directories;
    }

    /** @param array<string, array{size: int, sha256: string}> $files */
    public function copy(string $source, string $target, array $files): void
    {
        $this->directory($target);
        foreach ($files as $relative => $fingerprint) {
            if (! $this->safeRelative($relative)) {
                throw new BackupFailure('Unsafe inventory path.');
            }
            $destination = $target.'/'.$relative;
            File::ensureDirectoryExists(dirname($destination), 0700);
            if (! copy($source.'/'.$relative, $destination) || $this->fingerprint($destination) !== $fingerprint) {
                throw new BackupFailure('Copied file does not match its source.');
            }
            $this->protect($destination);
        }
    }

    public function assertSpace(string $root, int $required): void
    {
        $free = disk_free_space($root);
        $reserve = max(0, (int) config('backup.minimum_free_bytes'));
        if ($free === false || $free < $reserve + $required) {
            throw new BackupFailure('Insufficient free backup space.');
        }
    }

    /** @return array<string, mixed> */
    public function readJson(string $path): array
    {
        if (! is_file($path) || is_link($path) || filesize($path) > 16777216) {
            throw new BackupFailure('Managed manifest is missing or exceeds the supported size.');
        }
        $value = json_decode((string) file_get_contents($path), true);
        if (! is_array($value)) {
            throw new BackupFailure('Managed manifest is invalid.');
        }

        return $value;
    }

    // Only a freshly allocated child or fully verified managed generation may be removed.
    public function removeChild(string $root, string $path): void
    {
        $root = $this->canonical($root);
        $child = $this->canonical($path);
        if ($child === $root || dirname($child) !== $root || ! preg_match('/^(?:\.partial-)?lpka-\d{8}T\d{6}Z-[a-f0-9]{12}$/', basename($child))) {
            throw new BackupFailure('Refusing deletion outside an exact managed backup child.');
        }
        $this->inventory($child, false); // Reject links before recursive deletion.
        if (! File::deleteDirectory($child)) {
            throw new BackupFailure('Managed partial cleanup failed.');
        }
    }
}

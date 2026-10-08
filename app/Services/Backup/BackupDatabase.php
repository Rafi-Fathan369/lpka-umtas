<?php

namespace App\Services\Backup;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

class BackupDatabase
{
    public function __construct(private BackupFilesystem $files) {}

    public function source(): Connection
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql' || ! preg_match('/^[a-zA-Z0-9_]+$/', $connection->getDatabaseName()) || $connection->getTablePrefix() !== '') {
            throw new BackupFailure('Backups require an unprefixed MySQL application database.');
        }
        $database = $connection->getDatabaseName();
        $unsupported = $connection->selectOne("SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND (TABLE_TYPE <> 'BASE TABLE' OR ENGINE <> 'InnoDB')", [$database]);
        $routines = $connection->selectOne('SELECT COUNT(*) AS total FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?', [$database]);
        $events = $connection->selectOne('SELECT COUNT(*) AS total FROM information_schema.EVENTS WHERE EVENT_SCHEMA = ?', [$database]);
        if ((int) $unsupported->total || (int) $routines->total || (int) $events->total) {
            throw new BackupFailure('Non-InnoDB tables, views, routines or events need a separate operator backup plan.');
        }

        return $connection;
    }

    /** @return array<string, array{columns: list<string>, rows: int, sha256: string, schema_sha256: string}> */
    public function snapshot(Connection $connection): array
    {
        $schema = $connection->getSchemaBuilder();
        $tables = $schema->getTableListing($connection->getDriverName() === 'mysql' ? $connection->getDatabaseName() : null, false);
        sort($tables);
        $snapshot = [];
        foreach ($tables as $table) {
            $columns = $schema->getColumnListing($table);
            $hashes = [];
            foreach ($connection->table($table)->select($columns)->cursor() as $row) {
                // Hash length-delimited raw scalar bytes; JSON encoding would lose invalid UTF-8/BLOBs.
                $context = hash_init('sha256');
                foreach ($columns as $column) {
                    $value = $row->$column;
                    hash_update($context, $value === null ? 'N;' : 'V'.strlen((string) $value).':'.(string) $value.';');
                }
                $hashes[] = hash_final($context);
            }
            sort($hashes);
            $indexes = $schema->getIndexes($table);
            $foreignKeys = $schema->getForeignKeys($table);
            foreach ($foreignKeys as &$foreignKey) {
                if ($connection->getDriverName() === 'mysql' && $foreignKey['foreign_schema'] !== $connection->getDatabaseName()) {
                    throw new BackupFailure('Cross-database foreign keys require a separate recovery plan.');
                }
                $foreignKey['foreign_schema'] = '@application';
            }
            unset($foreignKey);
            usort($indexes, fn ($a, $b) => strcmp($a['name'], $b['name']));
            usort($foreignKeys, fn ($a, $b) => strcmp((string) $a['name'], (string) $b['name']));
            $schemaHash = hash('sha256', json_encode([$schema->getColumns($table), $indexes, $foreignKeys], JSON_THROW_ON_ERROR));
            $snapshot[$table] = ['columns' => $columns, 'rows' => count($hashes), 'sha256' => hash('sha256', implode('', $hashes)), 'schema_sha256' => $schemaHash];
        }

        return $snapshot;
    }

    public function executable(string $key): string
    {
        $path = config('backup.'.$key);
        if (! is_string($path) || ! preg_match('~^(?:[A-Za-z]:[/\\\\]|/)~', $path) || ! is_file($path) || (PHP_OS_FAMILY !== 'Windows' && ! is_executable($path))) {
            throw new BackupFailure('Configure an existing absolute MySQL client executable.');
        }

        return $this->files->canonical($path);
    }

    public function estimatedBytes(Connection $connection): int
    {
        $estimate = $connection->selectOne('SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [$connection->getDatabaseName()]);

        return (int) $estimate->bytes * 2;
    }

    /** @param list<string> $arguments */
    public function runClient(string $binary, Connection $connection, string $directory, array $arguments, ?string $inputFile = null): void
    {
        $options = $directory.'/.mysql-'.bin2hex(random_bytes(8)).'.cnf';
        $input = null;
        try {
            $settings = ['host' => $connection->getConfig('host'), 'port' => $connection->getConfig('port'), 'user' => $connection->getConfig('username'), 'password' => $connection->getConfig('password'), 'default-character-set' => 'utf8mb4'];
            if ($connection->getConfig('unix_socket')) {
                $settings['socket'] = $connection->getConfig('unix_socket');
            }
            if ($connection->getConfig('options')) {
                // Do not silently discard TLS/client settings and downgrade the operator's connection.
                throw new BackupFailure('Custom MySQL connection options require an explicit secure client plan.');
            }
            $bytes = "[client]\n";
            foreach ($settings as $key => $value) {
                if (! is_scalar($value) && $value !== null) {
                    throw new BackupFailure('Unsupported MySQL client configuration.');
                }
                $bytes .= $key.'="'.str_replace(['\\', '"', "\n", "\r", "\t"], ['\\\\', '\\"', '\\n', '\\r', '\\t'], (string) $value)."\"\n";
            }
            $this->files->write($options, $bytes);
            // Read only this protected runtime connection; also bypass ambient encrypted login paths.
            $process = new Process([$binary, '--defaults-file='.$options, ...$arguments], null, ['MYSQL_PWD' => false, 'MYSQL_TEST_LOGIN_FILE' => $options.'.login-disabled'], null, max(1, (int) config('backup.timeout_seconds')));
            if ($inputFile !== null) {
                $input = fopen($inputFile, 'rb');
                if ($input === false) {
                    throw new BackupFailure('Cannot open the verified database dump.');
                }
                $process->setInput($input);
            }
            $process->disableOutput();
            $process->run();
            if (! $process->isSuccessful()) {
                throw new BackupFailure('MySQL client failed; incomplete output is not a backup.');
            }
        } catch (BackupFailure $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new BackupFailure('MySQL client execution failed.');
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_file($options) && ! unlink($options)) {
                throw new BackupFailure('Temporary client credential cleanup failed.');
            }
        }
    }

    public function dump(Connection $connection, string $directory): void
    {
        $this->runClient($this->executable('mysqldump'), $connection, $directory, ['--single-transaction', '--triggers', '--skip-routines', '--skip-events', '--hex-blob', '--no-tablespaces', '--column-statistics=0', '--set-gtid-purged=OFF', '--result-file='.$directory.'/database.sql', $connection->getDatabaseName()]);
        $this->validateDump($directory.'/database.sql');
        $this->files->protect($directory.'/database.sql');
    }

    public function validateDump(string $path): void
    {
        if (! is_file($path) || filesize($path) < 100) {
            throw new BackupFailure('Database dump is empty or incomplete.');
        }
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new BackupFailure('Database dump cannot be inspected.');
        }
        try {
            $head = fread($stream, 1024);
            fseek($stream, max(0, (int) filesize($path) - 4096));
            $tail = stream_get_contents($stream);
            if (! is_string($head) || ! str_contains($head, 'MySQL dump') || ! is_string($tail) || ! str_contains($tail, '-- Dump completed on ')) {
                throw new BackupFailure('Database dump completion marker is missing.');
            }
        } finally {
            fclose($stream);
        }
    }

    public function restore(Connection $source, string $directory, string $database): Connection
    {
        if (! preg_match('/^lpka_restore_[a-z0-9_]{8,48}$/', $database) || $database === $source->getDatabaseName()) {
            throw new BackupFailure('Restore validation requires a new lpka_restore_ database name.');
        }
        $binary = $this->executable('mysql');
        if ($source->selectOne('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$database]) !== null) {
            throw new BackupFailure('Restore target already exists; nothing was overwritten.');
        }
        // No IF NOT EXISTS, DROP, migrate:fresh or filesystem replacement is ever used.
        $source->statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $this->runClient($binary, $source, $directory, ['--binary-mode=1', $database], $directory.'/database.sql');
        $config = $source->getConfig();
        unset($config['name']);
        $config['url'] = null;
        $config['database'] = $database;
        config(['database.connections.backup_restore_check' => $config]);
        DB::purge('backup_restore_check');
        $restored = DB::connection('backup_restore_check');
        if ($restored->getDatabaseName() !== $database || $restored->selectOne('SELECT DATABASE() AS name')->name !== $database) {
            throw new BackupFailure('Restore connection selected the wrong database.');
        }

        return $restored;
    }

    public function assertForeignKeys(Connection $connection): void
    {
        $keys = $connection->select('SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION', [$connection->getDatabaseName()]);
        $groups = [];
        foreach ($keys as $key) {
            $groups[$key->TABLE_NAME.'.'.$key->CONSTRAINT_NAME][] = $key;
        }
        $wrap = $connection->getQueryGrammar()->wrap(...);
        foreach ($groups as $parts) {
            $join = $notNull = [];
            foreach ($parts as $part) {
                $join[] = 'c.'.$wrap($part->COLUMN_NAME).' = p.'.$wrap($part->REFERENCED_COLUMN_NAME);
                $notNull[] = 'c.'.$wrap($part->COLUMN_NAME).' IS NOT NULL';
            }
            $first = $parts[0];
            $bad = $connection->selectOne('SELECT COUNT(*) AS total FROM '.$wrap($first->TABLE_NAME).' c LEFT JOIN '.$wrap($first->REFERENCED_TABLE_NAME).' p ON '.implode(' AND ', $join).' WHERE '.implode(' AND ', $notNull).' AND p.'.$wrap($first->REFERENCED_COLUMN_NAME).' IS NULL');
            if ((int) $bad->total !== 0) {
                throw new BackupFailure('Restored foreign-key references are inconsistent.');
            }
        }
    }
}

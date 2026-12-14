<?php

use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Backup\BackupDatabase;
use App\Services\Backup\BackupFailure;
use App\Services\Backup\BackupFileReferences;
use App\Services\Backup\BackupFilesystem;
use App\Services\Backup\BackupManifest;
use App\Services\Backup\ManagedBackup;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function r6Dump(): string
{
    return '-- MySQL dump 10.13'."\n".str_repeat('-- fixture database bytes', 10)."\n-- Dump completed on 2026-10-08 00:00:00\n";
}

function r6DatabaseFake(?Closure $dump = null): BackupDatabase
{
    $fake = Mockery::mock(BackupDatabase::class, [app(BackupFilesystem::class)])->makePartial();
    $fake->shouldReceive('source')->andReturn(DB::connection());
    $fake->shouldReceive('estimatedBytes')->andReturn(0);
    $fake->shouldReceive('dump')->andReturnUsing($dump ?? fn ($connection, $directory) => app(BackupFilesystem::class)->write($directory.'/database.sql', r6Dump()));
    app()->instance(BackupDatabase::class, $fake);

    return $fake;
}

function r6Create(): array
{
    r6DatabaseFake();

    return app(ManagedBackup::class)->create(true);
}

beforeEach(function () {
    $this->r6Temporary = str_replace('\\', '/', sys_get_temp_dir()).'/lpka-r6-test-'.bin2hex(random_bytes(8));
    mkdir($this->r6Temporary, 0700);
    // Maintenance fixtures must never toggle the running Herd application's down files.
    File::ensureDirectoryExists($this->r6Temporary.'/application/framework', 0700);
    app()->useStoragePath($this->r6Temporary.'/application');
    foreach (['submissions', 'report_archives', 'agenda_attachments', 'public_downloads', 'public_media', 'public'] as $disk) {
        mkdir($this->r6Temporary.'/'.$disk, 0700);
        config(["filesystems.disks.$disk.root" => $this->r6Temporary.'/'.$disk, "filesystems.disks.$disk.driver" => 'local']);
    }
    config(['filesystems.disks.local.root' => $this->r6Temporary.'/submissions', 'backup.destination' => $this->r6Temporary.'/managed', 'backup.minimum_free_bytes' => 0, 'backup.retention_count' => 7, 'backup.mysqldump' => PHP_BINARY, 'backup.mysql' => PHP_BINARY]);
    // Most tests exercise artifact behavior without spawning Windows ACL tools per fixture.
    // The separate real-permission case uses the concrete service.
    $files = Mockery::mock(BackupFilesystem::class)->makePartial();
    $files->shouldReceive('protect')->andReturnNull();
    app()->instance(BackupFilesystem::class, $files);
});

afterEach(function () {
    if (app()->maintenanceMode()->active()) {
        Artisan::call('up');
    }
    $path = realpath($this->r6Temporary);
    $parent = realpath(sys_get_temp_dir());
    if ($path && $parent && dirname($path) === $parent && str_starts_with(basename($path), 'lpka-r6-test-')) {
        File::deleteDirectory($path);
    }
});

test('backup has no HTTP execution or download routes for any application role', function () {
    foreach (Route::getRoutes() as $route) {
        expect($route->uri())->not->toContain('backup');
    }
    $app = Mockery::mock(Application::class);
    $app->shouldReceive('runningInConsole')->once()->andReturnFalse();
    $backup = new ManagedBackup(app(BackupFilesystem::class), app(BackupDatabase::class), app(BackupManifest::class), app(BackupFileReferences::class), app(AuditRecorder::class), $app);
    expect(fn () => $backup->create(true))->toThrow(BackupFailure::class, 'console-only');
    expect(is_dir(config('backup.destination')))->toBeFalse();
});

test('backup refuses missing acknowledgement without entering maintenance or writing content', function () {
    $before = DB::table('audit_logs')->count();
    $this->artisan('lpka:backup')->assertExitCode(1);
    expect(app()->maintenanceMode()->active())->toBeFalse();
    expect(DB::table('audit_logs')->count())->toBe($before);
});

test('backup destination rejects repository public source relative and ancestor paths', function (string $choice) {
    $path = match ($choice) {
        'repository' => base_path('backups'), 'public' => public_path('backup'),
        'source' => $this->r6Temporary.'/submissions/backup', 'ancestor' => dirname(base_path()),
        'relative' => 'backups', 'traversal' => $this->r6Temporary.'/../backup',
    };
    config(['backup.destination' => $path]);
    expect(fn () => app(BackupFilesystem::class)->destination())->toThrow(BackupFailure::class);
})->with(['repository', 'public', 'source', 'ancestor', 'relative', 'traversal']);

test('unknown existing destination is not adopted or altered', function () {
    mkdir(config('backup.destination'));
    file_put_contents(config('backup.destination').'/historical.txt', 'preserve');
    expect(fn () => app(BackupFilesystem::class)->destination())->toThrow(BackupFailure::class, 'not an application-managed');
    expect(file_get_contents(config('backup.destination').'/historical.txt'))->toBe('preserve');
});

test('operating system protects new backup directory and secret file', function () {
    $files = new BackupFilesystem;
    $path = $this->r6Temporary.'/protected';
    $files->directory($path);
    $files->write($path.'/credential.cnf', 'test-only');
    if (PHP_OS_FAMILY === 'Windows') {
        $process = new Process([getenv('SystemRoot').'/System32/icacls.exe', str_replace('/', '\\', $path)]);
        $process->mustRun();
        expect($process->getOutput())->not->toContain('(I)')->toContain('(OI)(CI)(F)');
    } else {
        expect(fileperms($path) & 0777)->toBe(0700);
        expect(fileperms($path.'/credential.cnf') & 0777)->toBe(0600);
    }
});

test('all authoritative domains and historical versions are copied once with deterministic hashes', function () {
    foreach (['submissions', 'report_archives', 'agenda_attachments', 'public_downloads', 'public_media', 'public'] as $disk) {
        mkdir($this->r6Temporary.'/'.$disk.'/retained');
        file_put_contents($this->r6Temporary.'/'.$disk.'/retained/old.pdf', 'old-'.$disk);
        file_put_contents($this->r6Temporary.'/'.$disk.'/retained/current.pdf', 'current-'.$disk);
        file_put_contents($this->r6Temporary.'/'.$disk.'/.gitignore', '*');
    }
    $before = app(BackupDatabase::class)->snapshot(DB::connection());
    $result = r6Create();
    expect($result['tables'])->toHaveKeys(['users', 'submissions', 'submission_output_files', 'letter_details', 'agendas', 'report_archive_file_versions']);
    expect(count($result['domains']))->toBe(6);
    expect($result['domains']['submissions']['disks'])->toBe(['submissions', 'local']);
    foreach ($result['domains'] as $domain => $settings) {
        expect(count($settings['files']))->toBe(2);
        expect($settings['files']['retained/old.pdf']['sha256'])->toBe(hash('sha256', 'old-'.$domain));
    }
    expect(app(BackupManifest::class)->verify(config('backup.destination'), $result['id'])['status'])->toBe('COMPLETE');
    expect(AuditLog::where('event', 'BACKUP_STARTED')->count())->toBe(1);
    expect(AuditLog::where('event', 'BACKUP_COMPLETED')->count())->toBe(1);
    $after = app(BackupDatabase::class)->snapshot(DB::connection());
    unset($before['audit_logs'], $after['audit_logs']);
    expect($after)->toBe($before);
    expect(app()->maintenanceMode()->active())->toBeFalse();
});

test('empty lazily created domains are represented without modifying source storage', function () {
    rmdir($this->r6Temporary.'/agenda_attachments');
    $result = r6Create();
    expect($result['domains']['agenda_attachments']['source_existed'])->toBeFalse();
    expect($result['domains']['agenda_attachments']['files'])->toBe([]);
    expect(is_dir($this->r6Temporary.'/agenda_attachments'))->toBeFalse();
});

test('backup fails closed for unsupported remote and overlapping domains', function (string $reason) {
    if ($reason === 'remote') {
        config(['filesystems.disks.public_media.driver' => 's3']);
    } else {
        mkdir($this->r6Temporary.'/submissions/media');
        config(['filesystems.disks.public_media.root' => $this->r6Temporary.'/submissions/media']);
    }
    expect(fn () => app(BackupFilesystem::class)->roots())->toThrow(BackupFailure::class);
})->with(['remote', 'overlap']);

test('unexpected credentials and temporary files in upload domains are rejected', function (string $filename) {
    file_put_contents($this->r6Temporary.'/public/'.$filename, 'secret-marker');
    expect(fn () => app(BackupFilesystem::class)->inventory($this->r6Temporary.'/public'))->toThrow(BackupFailure::class);
})->with(['.env', 'auth.json', 'database.sql', 'client.cnf', 'upload.tmp']);

test('missing executable and unsupported sqlite fail without a complete artifact', function () {
    config(['backup.mysqldump' => $this->r6Temporary.'/missing.exe']);
    expect(fn () => app(BackupDatabase::class)->executable('mysqldump'))->toThrow(BackupFailure::class);
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getDriverName')->andReturn('sqlite');
    DB::shouldReceive('connection')->andReturn($connection);
    expect(fn () => app(BackupDatabase::class)->source())->toThrow(BackupFailure::class, 'MySQL');
});

test('empty truncated and missing completion dumps are never accepted', function (string $bytes) {
    $path = $this->r6Temporary.'/database.sql';
    file_put_contents($path, $bytes);
    expect(fn () => app(BackupDatabase::class)->validateDump($path))->toThrow(BackupFailure::class);
})->with(['', '-- MySQL dump', str_repeat('x', 200), '-- MySQL dump'.str_repeat('x', 200)]);

test('failed client removes temporary credentials and never displays its password or process error', function () {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getConfig')->andReturnUsing(fn ($key) => ['host' => '127.0.0.1', 'port' => 3306, 'username' => 'fixture-user', 'password' => 'SECRET_SENTINEL_123', 'options' => [], 'unix_socket' => null][$key]);
    try {
        app(BackupDatabase::class)->runClient(PHP_BINARY, $connection, $this->r6Temporary, []);
        $this->fail('The PHP executable must reject MySQL client arguments.');
    } catch (BackupFailure $exception) {
        foreach (['SECRET_SENTINEL', 'fixture-user', '--defaults'] as $private) {
            expect($exception->getMessage())->not->toContain($private);
        }
    }
    expect(glob($this->r6Temporary.'/.mysql-*.cnf'))->toBe([]);
});

test('failed dump cleans only its new partial leaves previous backups and restores maintenance state', function () {
    $good = r6Create();
    $fake = Mockery::mock(BackupDatabase::class, [app(BackupFilesystem::class)])->makePartial();
    $fake->shouldReceive('source')->andReturn(DB::connection());
    $fake->shouldReceive('estimatedBytes')->andReturn(0);
    $fake->shouldReceive('dump')->andReturnUsing(function ($connection, $directory) {
        file_put_contents($directory.'/database.sql', 'partial');
        throw new BackupFailure('Fixture client failed.');
    });
    app()->instance(BackupDatabase::class, $fake);
    config(['backup.retention_count' => 1]);
    expect(fn () => app(ManagedBackup::class)->create(true))->toThrow(BackupFailure::class, 'Fixture client failed');
    expect(glob(config('backup.destination').'/.partial-*'))->toBe([]);
    expect(app(BackupManifest::class)->verify(config('backup.destination'), $good['id'])['status'])->toBe('COMPLETE');
    expect(AuditLog::where('event', 'BACKUP_FAILED')->count())->toBe(1);
    expect(app()->maintenanceMode()->active())->toBeFalse();
});

test('backup preserves an operator maintenance window on success and failure', function () {
    Artisan::call('down');
    r6Create();
    expect(app()->maintenanceMode()->active())->toBeTrue();
    config(['backup.minimum_free_bytes' => PHP_INT_MAX]);
    expect(fn () => app(ManagedBackup::class)->create(true))->toThrow(BackupFailure::class, 'Insufficient');
    expect(app()->maintenanceMode()->active())->toBeTrue();
});

test('overlap lock rejects a second operation without publishing or deleting artifacts', function () {
    $root = app(BackupFilesystem::class)->destination();
    $lock = fopen($root.'/.backup.lock', 'c');
    flock($lock, LOCK_EX | LOCK_NB);
    try {
        expect(fn () => app(ManagedBackup::class)->locked(fn () => null))->toThrow(BackupFailure::class, 'holds the destination lock');
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
});

test('a changing database or file source rejects a generation', function (string $source) {
    r6DatabaseFake(function ($connection, $directory) use ($source) {
        file_put_contents($directory.'/database.sql', r6Dump());
        if ($source === 'database') {
            PostCategory::create(['name' => 'concurrent-fixture', 'slug' => 'concurrent-fixture']);
        } else {
            file_put_contents(config('filesystems.disks.public.root').'/changed.pdf', 'changed');
        }
    });
    expect(fn () => app(ManagedBackup::class)->create(true))->toThrow(BackupFailure::class, 'changed during backup');
    expect(glob(config('backup.destination').'/lpka-*'))->toBe([]);
})->with(['database', 'file']);

test('manifest rejects changed dump manifest bytes file bytes and unexpected artifacts', function (string $part) {
    $good = r6Create();
    $root = config('backup.destination');
    $directory = $root.'/'.$good['id'];
    match ($part) {
        'dump' => file_put_contents($directory.'/database.sql', 'x', FILE_APPEND),
        'manifest' => file_put_contents($directory.'/manifest.json', 'x', FILE_APPEND),
        'file' => file_put_contents($directory.'/files/public/new.pdf', 'x'),
        'unknown' => file_put_contents($directory.'/client.cnf', 'secret'),
        'directory' => mkdir($directory.'/unknown-empty'),
        'placeholder' => file_put_contents($directory.'/.gitignore', 'manual artifact'),
        'nested-placeholder' => file_put_contents($directory.'/files/public/.gitignore', 'manual artifact'),
    };
    expect(fn () => app(BackupManifest::class)->verify($root, $good['id']))->toThrow(BackupFailure::class);
})->with(['dump', 'manifest', 'file', 'unknown', 'directory', 'placeholder', 'nested-placeholder']);

test('retention preserves a generation containing an unmanifested placeholder file', function () {
    $first = r6Create();
    $root = config('backup.destination');
    file_put_contents($root.'/'.$first['id'].'/.gitignore', 'manual artifact');
    config(['backup.retention_count' => 1]);
    $second = r6Create();
    expect(file_get_contents($root.'/'.$first['id'].'/.gitignore'))->toBe('manual artifact');
    expect(app(BackupManifest::class)->verify($root, $second['id'])['status'])->toBe('COMPLETE');
});

test('retention keeps newest and last good generation unknown historical and invalid artifacts', function () {
    $first = r6Create();
    $root = config('backup.destination');
    mkdir($root.'/historical-r5');
    file_put_contents($root.'/historical-r5/old.sql', 'preserve');
    $bad = 'lpka-20000101T000000Z-aaaaaaaaaaaa';
    mkdir($root.'/'.$bad);
    file_put_contents($root.'/'.$bad.'/unknown.txt', 'preserve');
    config(['backup.retention_count' => 0]);
    $second = r6Create();
    expect(is_dir($root.'/'.$first['id']))->toBeFalse();
    expect(app(BackupManifest::class)->verify($root, $second['id'])['status'])->toBe('COMPLETE');
    expect(file_get_contents($root.'/historical-r5/old.sql'))->toBe('preserve');
    expect(file_get_contents($root.'/'.$bad.'/unknown.txt'))->toBe('preserve');
    expect(fn () => app(ManagedBackup::class)->retain($root, 'not-valid'))->toThrow(BackupFailure::class);
    expect(is_dir($root.'/'.$second['id']))->toBeTrue();
});

test('restore rehearsal verifies isolated database files references and original data without a live restore', function () {
    file_put_contents($this->r6Temporary.'/public/retained.pdf', 'retained');
    $good = r6Create();
    $source = DB::connection();
    $restored = Mockery::mock(Connection::class);
    $fake = Mockery::mock(BackupDatabase::class, [app(BackupFilesystem::class)])->makePartial();
    $fake->shouldReceive('source')->andReturn($source);
    $fake->shouldReceive('restore')->with($source, config('backup.destination').'/'.$good['id'], 'lpka_restore_fixture_only')->once()->andReturn($restored);
    $fake->shouldReceive('snapshot')->with($restored)->once()->andReturn($good['tables']);
    $fake->shouldReceive('assertForeignKeys')->with($restored)->once()->andReturnNull();
    app()->instance(BackupDatabase::class, $fake);
    $refs = Mockery::mock(BackupFileReferences::class, [app(BackupFilesystem::class)])->makePartial();
    $refs->shouldReceive('audit')->with($restored, Mockery::type('array'), Mockery::type('array'))->once()->andReturn($good['references']);
    app()->instance(BackupFileReferences::class, $refs);
    $before = app(BackupDatabase::class)->snapshot($source);
    $this->artisan('lpka:backup-restore-check', ['id' => $good['id'], '--database' => 'lpka_restore_fixture_only', '--quiesced' => true])->assertSuccessful();
    $after = app(BackupDatabase::class)->snapshot($source);
    unset($before['audit_logs'], $after['audit_logs']);
    expect($after)->toBe($before);
    $checks = glob(config('backup.destination').'/restore-checks/*/verification.json');
    expect($checks)->toHaveCount(1);
    expect(json_decode(file_get_contents($checks[0]), true)['live_files_unchanged'])->toBeTrue();
    $restoredFiles = glob(config('backup.destination').'/restore-checks/*/public/retained.pdf');
    expect(file_get_contents($restoredFiles[0]))->toBe('retained');
    expect(file_get_contents($this->r6Temporary.'/public/retained.pdf'))->toBe('retained');
});

test('restore verification fails on mismatched rows and never claims success', function () {
    $good = r6Create();
    $restored = Mockery::mock(Connection::class);
    $fake = Mockery::mock(BackupDatabase::class, [app(BackupFilesystem::class)])->makePartial();
    $fake->shouldReceive('source')->andReturn(DB::connection());
    $fake->shouldReceive('restore')->once()->andReturn($restored);
    $fake->shouldReceive('snapshot')->with($restored)->andReturn([]);
    $fake->shouldReceive('assertForeignKeys')->never();
    app()->instance(BackupDatabase::class, $fake);
    $this->artisan('lpka:backup-restore-check', ['id' => $good['id'], '--database' => 'lpka_restore_fixture_only', '--quiesced' => true])->assertExitCode(1);
    expect(AuditLog::where('event', 'BACKUP_RESTORE_VERIFIED')->count())->toBe(0);
    expect(AuditLog::where('event', 'BACKUP_RESTORE_FAILED')->count())->toBe(1);
    expect(glob(config('backup.destination').'/restore-checks/*/verification.json'))->toBe([]);
    expect(app()->maintenanceMode()->active())->toBeFalse();
});

test('unsafe restore target and existing isolated databases cannot be overwritten', function (string $target) {
    $source = Mockery::mock(Connection::class);
    $source->shouldReceive('getDatabaseName')->andReturn('lpka_umtas');
    $source->shouldReceive('statement')->never();
    if ($target === 'lpka_restore_already_exists') {
        $source->shouldReceive('selectOne')->andReturn((object) ['SCHEMA_NAME' => $target]);
    }
    expect(fn () => app(BackupDatabase::class)->restore($source, $this->r6Temporary, $target))->toThrow(BackupFailure::class);
})->with(['lpka_umtas', 'mysql', 'lpka_umtas_testing', '../other', 'lpka_restore_already_exists']);

test('file audit covers current historical and unpublished references and retains detached images', function () {
    $category = PostCategory::create(['name' => 'Fixture', 'slug' => 'fixture']);
    Post::create(['category_id' => $category->id, 'title' => 'Private news', 'slug' => 'private-news', 'content' => 'Private', 'thumbnail' => 'media/current.jpg', 'status' => 'DRAFT'])->delete();
    mkdir($this->r6Temporary.'/public_media/media');
    file_put_contents($this->r6Temporary.'/public_media/media/current.jpg', 'current');
    file_put_contents($this->r6Temporary.'/public_media/media/retained.jpg', 'retained');
    $domains = app(BackupFilesystem::class)->roots();
    $inventories = [];
    foreach ($domains as $domain => $settings) {
        $inventories[$domain] = app(BackupFilesystem::class)->inventory($settings['root']);
    }
    $report = app(BackupFileReferences::class)->audit(DB::connection(), $domains, $inventories);
    expect($report['public_media'])->toBe(['referenced' => 1, 'missing' => 0, 'invalid' => 0, 'size_mismatch' => 0, 'unreferenced' => 1]);
    $this->artisan('lpka:files-audit')->assertSuccessful();
    expect(file_get_contents($this->r6Temporary.'/public_media/media/retained.jpg'))->toBe('retained');
    unlink($this->r6Temporary.'/public_media/media/current.jpg');
    $this->artisan('lpka:files-audit')->assertExitCode(1);
    r6DatabaseFake();
    expect(fn () => app(ManagedBackup::class)->create(true))->toThrow(BackupFailure::class, 'references are missing');
});

test('file audit retains inactive division heroes and detects missing referenced bytes', function () {
    $division = Division::factory()->create(['is_active' => false, 'hero_image' => 'media/division.jpg']);
    mkdir($this->r6Temporary.'/public_media/media');
    file_put_contents($this->r6Temporary.'/public_media/media/division.jpg', 'retained division bytes');
    $domains = app(BackupFilesystem::class)->roots();
    $inventory = fn () => collect($domains)->mapWithKeys(fn ($settings, $domain) => [$domain => app(BackupFilesystem::class)->inventory($settings['root'])])->all();
    $references = app(BackupFileReferences::class);
    $report = $references->audit(DB::connection(), $domains, $inventory());
    expect($report['public_media'])->toBe(['referenced' => 1, 'missing' => 0, 'invalid' => 0, 'size_mismatch' => 0, 'unreferenced' => 0]);
    unlink($this->r6Temporary.'/public_media/media/division.jpg');
    expect($references->audit(DB::connection(), $domains, $inventory())['public_media']['missing'])->toBe(1)
        ->and($division->fresh()->hero_image)->toBe('media/division.jpg');
});

test('profile photos join authoritative backup references without adding a storage domain', function () {
    $user = User::factory()->create();
    $path = 'avatars/'.$user->id.'/'.str_repeat('a', 40).'.jpg';
    $user->forceFill(['avatar_path' => $path])->save();
    Storage::disk('public_media')->put($path, 'controlled-photo-fixture');
    $files = app(BackupFilesystem::class);
    $domains = $files->roots();
    $inventories = [];
    foreach ($domains as $domain => $settings) {
        $inventories[$domain] = $files->inventory($settings['root']);
    }
    $report = app(BackupFileReferences::class)->audit(DB::connection(), $domains, $inventories);
    expect($report['public_media']['referenced'])->toBe(1)->and($report['public_media']['missing'])->toBe(0);
    unset($inventories['public_media'][$path]);
    $report = app(BackupFileReferences::class)->audit(DB::connection(), $domains, $inventories);
    expect($report['public_media']['missing'])->toBe(1);
});

test('service photos remain authoritative backup references including inactive service owners', function () {
    $service = ServiceType::factory()->create(['is_active' => false]);
    $path = 'media/'.str_repeat('b', 40).'.jpg';
    $service->forceFill(['photo_path' => $path])->save();
    Storage::disk('public_media')->put($path, 'controlled-service-photo');
    $files = app(BackupFilesystem::class);
    $domains = $files->roots();
    $inventories = [];
    foreach ($domains as $domain => $settings) {
        $inventories[$domain] = $files->inventory($settings['root']);
    }
    $references = app(BackupFileReferences::class);
    expect($references->audit(DB::connection(), $domains, $inventories)['public_media']['referenced'])->toBe(1);
    unset($inventories['public_media'][$path]);
    expect($references->audit(DB::connection(), $domains, $inventories)['public_media']['missing'])->toBe(1);
});

test('backup manifest console log and audit never contain credentials or private content', function () {
    $user = User::factory()->create(['name' => 'PRIVATE_USER_SENTINEL', 'email' => 'private@example.invalid']);
    $category = PostCategory::create(['name' => 'PRIVATE_PERSON_SENTINEL', 'slug' => 'private']);
    Post::create(['category_id' => $category->id, 'title' => 'PRIVATE_TITLE_SENTINEL', 'slug' => 'private', 'content' => 'PRIVATE_CONTENT_SENTINEL', 'status' => 'DRAFT']);
    Log::spy();
    r6DatabaseFake();
    Artisan::call('lpka:backup', ['--quiesced' => true]);
    $ids = glob(config('backup.destination').'/lpka-*');
    $manifest = file_get_contents($ids[0].'/manifest.json');
    $audit = AuditLog::where('event', 'like', 'BACKUP_%')->get()->toJson();
    // Schema column names may include password/receipt_secret_hash; their VALUES must stay private.
    foreach (['PRIVATE_PERSON_SENTINEL', 'PRIVATE_TITLE_SENTINEL', 'PRIVATE_CONTENT_SENTINEL', 'PRIVATE_USER_SENTINEL', 'private@example.invalid', $user->getRawOriginal('password'), 'DB_PASSWORD', 'RECEIPT_SECRET_SENTINEL'] as $private) {
        expect($manifest.Artisan::output().$audit)->not->toContain($private);
    }
    Log::shouldHaveReceived('info')->with('Managed backup completed.', Mockery::on(fn ($metadata) => array_keys($metadata) === ['backup_id', 'removed_generations']))->once();
});

test('scheduled backup needs enabled schedule quiesced deployment and valid WIB time', function (bool $enabled, bool $quiesced, string $at, int $count) {
    config(['backup.schedule_enabled' => $enabled, 'backup.writers_quiesced' => $quiesced, 'backup.schedule_at' => $at]);
    require base_path('routes/console.php');
    $events = collect(Schedule::events())->filter(fn ($event) => str_contains($event->command ?? '', 'lpka:backup'));
    expect($events)->toHaveCount($count);
    if ($count) {
        $event = $events->first();
        expect($event->timezone)->toBe('Asia/Jakarta');
        expect($event->expression)->toBe('0 2 * * *');
        expect($event->withoutOverlapping)->toBeTrue();
        expect($event->onOneServer)->toBeTrue();
    }
})->with([[false, false, '02:00', 0], [true, false, '02:00', 0], [true, true, 'bad', 0], [true, true, '02:00', 1]]);

test('git ignore protects dumps and local fallback backup artifacts', function () {
    $process = new Process(['git', 'check-ignore', 'backups/test.sql', 'storage/backups/manifest.json', 'accidental.sql', '.backup-artifacts/private.pdf'], base_path());
    $process->mustRun();
    expect(explode("\n", trim(str_replace('\\', '/', $process->getOutput()))))->toHaveCount(4);
});

test('reference audit distinguishes missing unsafe and wrong-size retained input versions', function () {
    $submission = Submission::factory()->create();
    $requirement = $submission->serviceType->requirements()->create(['name' => 'PDF fixture', 'document_code' => 'R6', 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'sort_order' => 1, 'is_required' => true]);
    foreach (['retained/old.pdf', 'retained/current.pdf', '../unsafe.pdf'] as $i => $path) {
        $submission->files()->create(['service_requirement_id' => $requirement->id, 'document_category' => 'R6', 'original_name' => 'fixture.pdf', 'stored_name' => basename($path), 'file_path' => $path, 'mime_type' => 'application/pdf', 'file_size' => 100, 'version' => $i + 1, 'is_current' => $i === 2]);
    }
    mkdir($this->r6Temporary.'/submissions/retained');
    file_put_contents($this->r6Temporary.'/submissions/retained/old.pdf', 'wrong-size');
    $files = app(BackupFilesystem::class);
    $domains = $files->roots();
    $inventories = [];
    foreach ($domains as $domain => $settings) {
        $inventories[$domain] = $files->inventory($settings['root']);
    }
    $report = app(BackupFileReferences::class)->audit(DB::connection(), $domains, $inventories);
    expect($report['submissions'])->toBe(['referenced' => 2, 'missing' => 1, 'invalid' => 1, 'size_mismatch' => 1, 'unreferenced' => 0]);
    expect(fn () => app(BackupFileReferences::class)->assertComplete($report))->toThrow(BackupFailure::class);
    expect(file_get_contents($this->r6Temporary.'/submissions/retained/old.pdf'))->toBe('wrong-size');
});

test('backup rejects a symlinked storage root without following or deleting it', function () {
    $link = $this->r6Temporary.'/alias';
    $target = $this->r6Temporary.'/submissions';
    if (PHP_OS_FAMILY === 'Windows') {
        $process = new Process(['cmd.exe', '/c', 'mklink', '/J', str_replace('/', '\\', $link), str_replace('/', '\\', $target)]);
        $process->mustRun();
    } else {
        symlink($target, $link);
    }
    file_put_contents($target.'/retained.pdf', 'preserve');
    config(['filesystems.disks.public_media.root' => $link]);
    try {
        expect(fn () => app(BackupFilesystem::class)->roots())->toThrow(BackupFailure::class);
        expect(file_get_contents($target.'/retained.pdf'))->toBe('preserve');
    } finally {
        if (PHP_OS_FAMILY === 'Windows') {
            rmdir($link); // Remove only this verified junction; never its target.
        } else {
            unlink($link);
        }
    }
});

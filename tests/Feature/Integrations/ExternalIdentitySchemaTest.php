<?php

use App\Actions\Integrations\LinkExternalIdentityAction;
use App\DTOs\Integrations\SsoIdentity;
use App\Models\AuditLog;
use App\Models\ExternalIdentity;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function withLegacyIdentitySchema(Closure $test): void
{
    $previous = DB::getDefaultConnection();
    config(['database.connections.identity_schema_test' => array_merge(config('database.connections.sqlite'), [
        'database' => ':memory:', 'url' => null,
    ])]);
    DB::setDefaultConnection('identity_schema_test');
    try {
        Schema::create('users', fn (Blueprint $table) => $table->id());
        DB::table('users')->insert(['id' => 1]);
        Schema::create('external_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('provider', 40);
            $table->string('external_subject');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['provider', 'external_subject']);
        });
        $test(require database_path('migrations/2026_10_07_000013_make_external_identity_uniqueness_portable.php'));
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('identity_schema_test');
    }
}

test('opaque identity uniqueness preserves exact bytes and the provider namespace', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $student = User::factory()->create()->assignRole('mahasiswa');
    $action = app(LinkExternalIdentityAction::class);
    $pairs = [
        ['campus', 'Subject'], ['campus', 'subject'], ['campus', 'subject '], ['campus', ' subject'],
        ['campus', 'cafe'], ['campus', "caf\u{00E9}"], ['campus', "cafe\u{0301}"],
        ['other-campus', 'Subject'], ['ab', 'cde'], ['abc', 'de'],
    ];
    $ids = [];
    foreach ($pairs as [$provider, $subject]) {
        $identity = new SsoIdentity($provider, $subject);
        $mapping = $action->execute($admin, $student, $identity);
        $ids[] = $mapping->id;
        expect($mapping->fresh()->external_subject)->toBe($subject)
            ->and($action->execute($admin, $student, $identity)->id)->toBe($mapping->id);
    }
    expect(array_unique($ids))->toHaveCount(count($pairs))
        ->and(ExternalIdentity::count())->toBe(count($pairs))
        ->and(AuditLog::where('event', 'EXTERNAL_IDENTITY_LINKED')->count())->toBe(count($pairs));
    expect(Schema::hasIndex('external_identities', ['identity_key'], 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('external_identities', ['provider', 'external_subject'], 'unique'))->toBeFalse();
});

test('model creation derives the unique key and duplicate inserts fail at the database', function () {
    $user = User::factory()->create();
    $mapping = new ExternalIdentity(['provider' => 'campus', 'external_subject' => 'Subject', 'user_id' => $user->id]);
    $mapping->forceFill(['identity_key' => str_repeat('0', 64)])->save();
    expect($mapping->fresh()->identity_key)->toBe(ExternalIdentity::keyFor('campus', 'Subject'));
    expect(fn () => ExternalIdentity::create(['provider' => 'campus', 'external_subject' => 'Subject', 'user_id' => $user->id]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('external_identities')->insert([
        'provider' => 'campus', 'external_subject' => 'different', 'user_id' => $user->id,
        'identity_key' => $mapping->identity_key,
    ]))->toThrow(QueryException::class);
    expect(fn () => DB::table('external_identities')->insert([
        'provider' => 'campus', 'external_subject' => 'missing-key', 'user_id' => $user->id,
    ]))->toThrow(QueryException::class);
    expect(ExternalIdentity::count())->toBe(1);
});

test('noncanonical providers and invalid opaque subjects cannot create mappings', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $user = User::factory()->create();
    foreach ([['Campus', 'subject'], ['campus ', 'subject'], ['campus', ''], ['campus', "subject\n"],
        ['campus', str_repeat('a', 256)], ['campus', "\xFF"]] as [$provider, $subject]) {
        expect(fn () => app(LinkExternalIdentityAction::class)->execute($admin, $user, new SsoIdentity($provider, $subject)))
            ->toThrow(ValidationException::class);
        expect(fn () => ExternalIdentity::create(['provider' => $provider, 'external_subject' => $subject, 'user_id' => $user->id]))
            ->toThrow(ValidationException::class);
    }
    expect(ExternalIdentity::count())->toBe(0)->and(AuditLog::where('event', 'EXTERNAL_IDENTITY_LINKED')->count())->toBe(0);
});

test('a mismatched stored identity key fails closed even for the same local account', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $user = User::factory()->create();
    DB::table('external_identities')->insert([
        'provider' => 'other-campus', 'external_subject' => 'other-subject', 'user_id' => $user->id,
        'identity_key' => ExternalIdentity::keyFor('campus', 'subject'),
    ]);
    expect(fn () => app(LinkExternalIdentityAction::class)->execute($admin, $user, new SsoIdentity('campus', 'subject')))
        ->toThrow(HttpException::class);
    expect(ExternalIdentity::count())->toBe(1)->and(AuditLog::where('event', 'EXTERNAL_IDENTITY_LINKED')->count())->toBe(0);
});

test('the upgrade backfills populated legacy mappings without changing their historical data', function () {
    withLegacyIdentitySchema(function ($migration) {
        foreach (['Subject', 'subject', 'subject '] as $index => $subject) {
            DB::table('external_identities')->insert([
                'id' => $index + 1, 'provider' => 'campus', 'external_subject' => $subject,
                'user_id' => 1, 'created_by' => 1, 'created_at' => '2026-10-01 01:02:03', 'updated_at' => '2026-10-02 04:05:06',
            ]);
        }
        $before = DB::table('external_identities')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $migration->up();
        $migration->up(); // Safe resume after a MySQL DDL interruption or repeat invocation.
        $after = DB::table('external_identities')->orderBy('id')->get();
        expect($after->map(fn ($row) => array_diff_key((array) $row, ['identity_key' => true]))->all())->toBe($before)
            ->and($after->pluck('identity_key')->unique())->toHaveCount(3)
            ->and(Schema::hasIndex('external_identities', ['identity_key'], 'unique'))->toBeTrue()
            ->and(Schema::hasIndex('external_identities', ['provider', 'external_subject'], 'unique'))->toBeFalse();
        foreach ($after as $row) {
            expect($row->identity_key)->toBe(ExternalIdentity::keyFor($row->provider, $row->external_subject));
        }
        expect(fn () => DB::table('external_identities')->insert([
            'provider' => 'campus', 'external_subject' => 'duplicate', 'user_id' => 1, 'identity_key' => $after->first()->identity_key,
        ]))->toThrow(QueryException::class);
        expect(fn () => DB::table('external_identities')->insert([
            'provider' => 'campus', 'external_subject' => 'null-key', 'user_id' => 1,
        ]))->toThrow(QueryException::class);
        expect(fn () => DB::table('users')->where('id', 1)->delete())->toThrow(QueryException::class);
        expect(fn () => $migration->down())->toThrow(RuntimeException::class);
        expect(DB::table('external_identities')->count())->toBe(3)->and(DB::table('users')->count())->toBe(1);
    });
});

test('an interrupted upgrade resumes a partially backfilled key column', function () {
    withLegacyIdentitySchema(function ($migration) {
        Schema::table('external_identities', fn (Blueprint $table) => $table->char('identity_key', 64)->nullable());
        DB::table('external_identities')->insert([
            ['provider' => 'campus', 'external_subject' => 'first', 'user_id' => 1, 'identity_key' => ExternalIdentity::keyFor('campus', 'first')],
            ['provider' => 'campus', 'external_subject' => 'second', 'user_id' => 1, 'identity_key' => null],
        ]);
        $migration->up();
        expect(DB::table('external_identities')->whereNull('identity_key')->count())->toBe(0)
            ->and(DB::table('external_identities')->count())->toBe(2)
            ->and(Schema::hasIndex('external_identities', ['identity_key'], 'unique'))->toBeTrue();
    });
});

test('invalid legacy records halt the upgrade while preserving data and the old uniqueness guard', function () {
    withLegacyIdentitySchema(function ($migration) {
        DB::table('external_identities')->insert([
            ['provider' => 'campus', 'external_subject' => 'valid', 'user_id' => 1],
            ['provider' => 'Campus', 'external_subject' => 'invalid-provider', 'user_id' => 1],
        ]);
        expect(fn () => $migration->up())->toThrow(RuntimeException::class);
        expect(DB::table('external_identities')->count())->toBe(2)
            ->and(DB::table('external_identities')->whereNull('identity_key')->count())->toBe(2)
            ->and(Schema::hasIndex('external_identities', ['provider', 'external_subject'], 'unique'))->toBeTrue();
    });
});

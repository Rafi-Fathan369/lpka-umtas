<?php

use App\Actions\Submissions\CreateSubmissionAction;
use App\Enums\ServiceSubmissionMethod;
use App\Jobs\Ai\IndexKnowledgeSource;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\KnowledgeSource;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\SubmissionHistory;
use App\Models\User;
use App\Services\Ai\KnowledgeCatalog;
use App\Services\Ai\KnowledgeSearch;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function r1ServicePayload(ServiceType $service, array $overrides = []): array
{
    return array_replace($service->only(['division_id', 'code', 'name', 'slug', 'description', 'allow_guest', 'is_confidential', 'is_active']), $overrides);
}

function r1Pdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

function r1External(ServiceType $service): void
{
    $service->update(['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK, 'external_url' => 'https://forms.example.test/apply?source=lpka&form=1']);
}

beforeEach(function () {
    Storage::fake('submissions');
    Http::preventStrayRequests();
});

test('service model and database defaults preserve the existing internal intake', function () {
    $service = ServiceType::factory()->create();
    DB::table('service_types')->insert($service->only(['division_id', 'name', 'allow_guest', 'is_confidential', 'is_active']) + ['code' => 'LEGACY', 'slug' => 'legacy']);
    $legacy = ServiceType::where('code', 'LEGACY')->firstOrFail();
    expect($service->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL)
        ->and($legacy->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL)
        ->and($legacy->external_url)->toBeNull();
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->post(route('submissions.store'), ['service_type_id' => $legacy->id, 'title' => 'Draf internal', 'intent' => 'draft'])->assertRedirect();
    expect(Submission::sole()->status)->toBe('DRAFT');
});

test('the additive migration preserves populated legacy rows and defaults on SQLite', function () {
    $oldSchema = Schema::getFacadeRoot();
    $oldConnection = DB::getDefaultConnection();
    config(['database.connections.r1_legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    $connection = DB::connection('r1_legacy');
    $schema = $connection->getSchemaBuilder();
    Schema::swap($schema);
    DB::setDefaultConnection('r1_legacy');
    try {
        $schema->create('service_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        $schema->create('submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->string('tracking_code')->unique();
        });
        $connection->table('service_types')->insert(['id' => 1, 'name' => 'Layanan lama']);
        $connection->table('submissions')->insert(['id' => 1, 'service_type_id' => 1, 'tracking_code' => 'LPKA-2026-LEGACY']);
        $before = $connection->table('submissions')->first();
        $migration = require database_path('migrations/2026_10_08_000001_add_submission_channel_to_service_types.php');
        $migration->up();
        $migration->up();
        expect($connection->table('service_types')->value('submission_method'))->toBe(ServiceSubmissionMethod::INTERNAL->value)
            ->and($connection->table('service_types')->value('external_url'))->toBeNull()
            ->and($connection->table('service_types')->value('name'))->toBe('Layanan lama')
            ->and((array) $connection->table('submissions')->first())->toBe((array) $before);
        $connection->table('service_types')->insert(['name' => 'Layanan baru']);
        expect($connection->table('service_types')->where('id', 2)->value('submission_method'))->toBe(ServiceSubmissionMethod::INTERNAL->value);
    } finally {
        DB::setDefaultConnection($oldConnection);
        Schema::swap($oldSchema);
        DB::purge('r1_legacy');
    }
});

test('super admin creates and updates external service configuration through the existing editor', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->make();
    $payload = r1ServicePayload($service, ['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => 'https://forms.example.test/apply']);
    $this->actingAs($admin)->post(route('services.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
    $saved = ServiceType::where('code', $service->code)->firstOrFail();
    expect($saved->submission_method)->toBe(ServiceSubmissionMethod::EXTERNAL_LINK)->and($saved->external_url)->toBe($payload['external_url']);
    $this->get(route('services.edit', $saved))->assertOk()->assertSee('Jalur pengajuan')->assertSee('URL formulir eksternal');
    $this->put(route('services.update', $saved), r1ServicePayload($saved, ['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => 'https://another.example.test/form']))->assertSessionHasNoErrors();
    expect($saved->fresh()->external_url)->toBe('https://another.example.test/form')
        ->and(AuditLog::where('event', 'SERVICE_CONFIGURATION_SAVED')->where('subject_id', $saved->id)->count())->toBe(2);
    // An older client must not silently switch an existing external service to INTERNAL.
    $this->put(route('services.update', $saved), r1ServicePayload($saved, ['name' => 'Nama diperbarui']))->assertSessionHasNoErrors();
    expect($saved->fresh()->submission_method)->toBe(ServiceSubmissionMethod::EXTERNAL_LINK)
        ->and($saved->fresh()->external_url)->toBe('https://another.example.test/form');
    Http::assertNothingSent();
});

test('external service URLs reject unsafe or incomplete destinations', function (?string $url) {
    $service = ServiceType::factory()->create();
    $admin = User::factory()->create()->assignRole('super_admin');
    $payload = r1ServicePayload($service, ['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => $url]);
    $this->actingAs($admin)->putJson(route('services.update', $service), $payload)->assertUnprocessable()->assertJsonValidationErrors('external_url');
    expect($service->fresh()->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL)->and($service->fresh()->external_url)->toBeNull();
})->with([
    'missing' => [null], 'empty' => [''], 'javascript' => ['javascript:alert(1)'],
    'data' => ['data:text/html,test'], 'file' => ['file:///etc/passwd'], 'http' => ['http://forms.example.test/form'],
    'relative' => ['/form'], 'protocol relative' => ['//forms.example.test/form'], 'malformed' => ['not a url'],
    'credentials' => ['https://user:password@forms.example.test/form'], 'user without password' => ['https://user@forms.example.test/form'],
    'raw controls' => ["https://forms.example.test/a\nb"], 'encoded controls' => ['https://forms.example.test/%0d%0aLocation:evil'],
    'encoded NUL' => ['https://forms.example.test/%00'], 'backslash' => ['https://forms.example.test/\\evil'],
    'encoded backslash' => ['https://forms.example.test/%5cevil'], 'too long' => ['https://forms.example.test/'.str_repeat('a', 2048)],
]);

test('invalid channels and unimplemented profiles cannot be configured or smuggled into intake', function () {
    $service = ServiceType::factory()->create();
    $this->actingAs(User::factory()->create()->assignRole('super_admin'))
        ->putJson(route('services.update', $service), r1ServicePayload($service, ['submission_method' => 'UNKNOWN']))->assertUnprocessable()->assertJsonValidationErrors('submission_method');
    $this->putJson(route('services.update', $service), r1ServicePayload($service, ['form_profile' => 'CORRESPONDENCE']))->assertUnprocessable()->assertJsonValidationErrors('form_profile');
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->postJson(route('submissions.store'), [
        'service_type_id' => $service->id, 'title' => 'Forged', 'intent' => 'draft', 'submission_method' => 'INTERNAL', 'external_url' => 'https://evil.example.test', 'form_profile' => 'LPJ',
    ])->assertUnprocessable()->assertJsonValidationErrors(['submission_method', 'external_url', 'form_profile']);
    expect(Submission::count())->toBe(0);
});

test('direct model writes also validate external configuration', function () {
    $service = ServiceType::factory()->create();
    expect(fn () => $service->update(['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK, 'external_url' => 'javascript:alert(1)']))->toThrow(ValidationException::class);
    expect($service->fresh()->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL);
});

test('only an authorized super admin can change submission channels', function (string $role) {
    $service = ServiceType::factory()->create();
    $user = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? $service->division_id : null])->assignRole($role);
    $user->givePermissionTo('manage-services');
    $this->actingAs($user)->putJson(route('services.update', $service), r1ServicePayload($service, ['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => 'https://forms.example.test']))->assertForbidden();
    expect($service->fresh()->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guest service channel management is denied', function () {
    $service = ServiceType::factory()->create();
    $this->put(route('services.update', $service), r1ServicePayload($service, ['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => 'https://forms.example.test']))->assertRedirect(route('login'));
    expect($service->fresh()->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL);
});

test('public external CTA uses only the escaped persisted destination for guests and students', function (bool $authenticated) {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    r1External($service);
    if ($authenticated) {
        $this->actingAs(User::factory()->create()->assignRole('mahasiswa'));
    }
    $this->get(route('public.service', $service->slug).'?external_url=https://evil.example.test')
        ->assertOk()->assertSee('href="'.e($service->external_url).'" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('Isi formulir')->assertSee('tidak memperoleh kode pelacakan')
        ->assertDontSee('https://evil.example.test')->assertDontSee('Ajukan sebagai mahasiswa')->assertDontSee('Ajukan sebagai tamu')->assertDontSee('Login untuk mengajukan');
    $this->get(route('public.services'))->assertOk()->assertSee('Formulir eksternal')->assertSee(route('public.service', $service->slug), false);
    $service->update(['is_active' => false]);
    $this->get(route('public.service', $service->slug))->assertNotFound();
    Http::assertNothingSent();
})->with([false, true]);

test('an invalid destination introduced outside application validation fails closed in public views', function () {
    $service = ServiceType::factory()->create();
    DB::table('service_types')->where('id', $service->id)->update(['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => 'javascript:alert(1)']);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee('Formulir eksternal belum tersedia')->assertDontSee('javascript:')->assertDontSee('Login untuk mengajukan');
});

test('public internal CTAs and intake remain available for internal services', function () {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Pemeriksaan administrasi', 'is_required' => true]);
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee('Login untuk mengajukan')->assertSee('Ajukan sebagai tamu');
    $this->get(route('guest-submissions.create', ['service_type_id' => $service->id]))->assertOk()->assertSee($service->name);
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('public.service', $service->slug))->assertOk()->assertSee('Ajukan sebagai mahasiswa');
});

test('external services are absent from internal selectors and forged create requests cannot write files or history', function (bool $guest) {
    $service = ServiceType::factory()->create(['allow_guest' => true, 'name' => 'Layanan eksternal khusus']);
    $requirement = ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]);
    r1External($service);
    $payload = ['service_type_id' => $service->id, 'title' => 'Bypass', 'files' => [$requirement->id => r1Pdf()]];
    if ($guest) {
        $prefix = 'guest-submissions';
        $payload += ['guest_name' => 'Pemohon', 'guest_nim' => '2026001', 'guest_study_program' => 'Informatika', 'guest_faculty' => 'Teknik', 'guest_email' => 'guest@example.test', 'guest_phone' => '081234567890'];
    } else {
        $prefix = 'submissions';
        $payload['intent'] = 'draft';
        $this->actingAs(User::factory()->create()->assignRole('mahasiswa'));
    }
    $this->get(route($prefix.'.create'))->assertOk()->assertDontSee($service->name);
    $this->get(route($prefix.'.create', ['service_type_id' => $service->id]))->assertNotFound();
    $this->postJson(route($prefix.'.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('service_type_id');
    expect(Submission::count())->toBe(0)->and(SubmissionHistory::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with([false, true]);

test('create action rechecks a stale service channel under its lock', function (bool $guest) {
    $service = ServiceType::factory()->create(['allow_guest' => true]);
    $stale = $service->fresh();
    $requirement = ServiceRequirement::factory()->for($service)->create();
    r1External($service);
    $actor = $guest ? null : User::factory()->create()->assignRole('mahasiswa');
    expect(fn () => app(CreateSubmissionAction::class)->execute($stale, ['title' => 'Bypass', 'submission_method' => 'INTERNAL'], [$requirement->id => r1Pdf()], $actor, false))->toThrow(ValidationException::class);
    expect(Submission::count())->toBe(0)->and(SubmissionHistory::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with([false, true]);

test('channel flips preserve historical data and existing drafts can upload send and complete', function () {
    $service = ServiceType::factory()->create();
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    $requirement = ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]);
    $student = User::factory()->create()->assignRole('mahasiswa');
    $admin = User::factory()->create()->assignRole('super_admin');
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Draf historis'], [$requirement->id => r1Pdf()], $student, false);
    $before = $submission->fresh()->getAttributes();
    $history = $submission->histories()->firstOrFail()->getAttributes();
    $oldFile = $submission->files()->firstOrFail();
    $bytes = Storage::disk('submissions')->get($oldFile->file_path);
    $this->actingAs($admin)->put(route('services.update', $service), r1ServicePayload($service, ['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK->value, 'external_url' => 'https://forms.example.test']))->assertSessionHasNoErrors();
    expect($submission->fresh()->getAttributes())->toBe($before)->and($submission->histories()->firstOrFail()->getAttributes())->toBe($history);
    $this->get(route('submissions.show', $submission))->assertOk();
    $this->actingAs($student)->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => r1Pdf()])->assertSessionHasNoErrors();
    $this->post(route('submissions.submit', $submission))->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('workflow.verify', $submission))->assertSessionHasNoErrors();
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->files()->count())->toBe(2)->and($submission->approvals()->count())->toBe(1)
        ->and(Storage::disk('submissions')->get($oldFile->file_path))->toBe($bytes)->and($oldFile->fresh()->is_current)->toBeFalse();
    $final = $submission->fresh()->getAttributes();
    $this->put(route('services.update', $service), r1ServicePayload($service, ['submission_method' => ServiceSubmissionMethod::INTERNAL->value, 'external_url' => null]))->assertSessionHasNoErrors();
    expect($submission->fresh()->getAttributes())->toBe($final)->and($submission->histories()->firstOrFail()->getAttributes())->toBe($history)->and($service->requirements()->count())->toBe(1)->and($service->workflowSteps()->count())->toBe(1);
    $this->actingAs($student)->get(route('submissions.show', $submission))->assertOk();
    $this->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Draf baru', 'intent' => 'draft'])->assertSessionHasNoErrors();
    expect(Submission::count())->toBe(2);
});

test('historical revision workflow and confidential division file restrictions survive external channel changes', function () {
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'kepala_bagian', 'name' => 'Pemeriksaan bagian', 'is_required' => true]);
    $requirement = ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]);
    $student = User::factory()->create()->assignRole('mahasiswa');
    $head = User::factory()->create(['division_id' => $service->division_id])->assignRole('kepala_bagian');
    $submission = app(CreateSubmissionAction::class)->execute($service, ['title' => 'Riwayat rahasia'], [$requirement->id => r1Pdf()], $student, true);
    $oldFile = $submission->files()->firstOrFail();
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'revision_requested', 'notes' => 'Perbaiki dokumen', 'revision_requirements' => [$requirement->id]])->assertSessionHasNoErrors();
    r1External($service);
    $this->get(route('submissions.show', $submission))->assertOk();
    $this->get(route('submissions.files.download', $oldFile))->assertOk();
    foreach ([User::factory()->create()->assignRole('mahasiswa'), User::factory()->create()->assignRole('super_admin'), User::factory()->create()->assignRole('kepala_lpka'), User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian')] as $outsider) {
        $this->actingAs($outsider)->get(route('submissions.show', $submission))->assertForbidden();
        $this->get(route('submissions.files.download', $oldFile))->assertForbidden();
    }
    $this->actingAs($student)->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => r1Pdf()])->assertSessionHasNoErrors();
    expect($submission->fresh()->status)->toBe('REVISED');
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertSessionHasNoErrors();
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(2)->and($submission->files()->count())->toBe(2);
    Storage::disk('submissions')->assertExists($oldFile->file_path);
});

test('service knowledge freshness excludes the previous channel until explicitly reindexed', function () {
    $service = ServiceType::factory()->create(['name' => 'Pembinaan mahasiswa']);
    $admin = User::factory()->create()->assignRole('super_admin');
    $source = KnowledgeSource::create(['source_type' => 'service', 'source_id' => $service->id, 'title' => $service->name, 'is_active' => true, 'visibility' => 'PUBLIC']);
    app()->call([new IndexKnowledgeSource($source->id, $admin->id), 'handle']);
    expect(app(KnowledgeSearch::class)->search('Pembinaan', true))->not->toBeEmpty();
    $checksum = $source->fresh()->checksum;
    r1External($service);
    $document = app(KnowledgeCatalog::class)->resolve('service', $service->id);
    expect($document->checksum())->not->toBe($checksum)->and($document->content)->toContain('Formulir eksternal')->not->toContain($service->external_url)
        ->and($document->url)->toBe(route('public.service', $service->slug))->and(app(KnowledgeSearch::class)->search('Pembinaan', true))->toBe([]);
    app()->call([new IndexKnowledgeSource($source->id, $admin->id), 'handle']);
    expect(app(KnowledgeSearch::class)->search('Pembinaan', true))->not->toBeEmpty();
    Http::assertNothingSent();
});

test('application configuration logs exclude external URL query secrets', function () {
    Log::spy();
    $service = ServiceType::factory()->create();
    $service->update(['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK, 'external_url' => 'https://forms.example.test?token=SECRET-LINK']);
    // RefreshDatabase holds the outer transaction; exercise its deferred log callbacks.
    app('db.transactions')->commit(DB::getDefaultConnection(), 1, 0);
    Log::shouldHaveReceived('notice')->withArgs(fn ($event, $context) => $event === 'SERVICE_CONFIGURATION_SAVED' && ! str_contains(json_encode($context), 'SECRET-LINK'));
    Log::shouldHaveReceived('notice')->withArgs(fn ($event, $context) => ! str_contains(json_encode($context), 'SECRET-LINK'))->twice();
    expect(AuditLog::where('event', 'SERVICE_CONFIGURATION_SAVED')->get()->toJson())->not->toContain('SECRET-LINK');
});

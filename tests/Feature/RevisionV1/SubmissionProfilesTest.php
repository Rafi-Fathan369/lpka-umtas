<?php

use App\Actions\Submissions\ApproveSubmissionStepAction;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\ReleaseSubmissionOutputAction;
use App\Actions\Submissions\RequestSubmissionRevisionAction;
use App\Actions\Submissions\SyncAdministrativeDocumentsAction;
use App\Actions\Submissions\UploadSubmissionFileAction;
use App\Actions\Submissions\UploadSubmissionOutputAction;
use App\Actions\Submissions\VerifySubmissionAction;
use App\Enums\ServiceFormProfile;
use App\Enums\ServiceSubmissionMethod;
use App\Models\AdministrativeDocumentEntry;
use App\Models\AuditLog;
use App\Models\Ormawa;
use App\Models\ReportArchive;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionOutputFile;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function r3Pdf(string $name = 'complete.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

function r3OversizedPdf(): UploadedFile
{
    $file = UploadedFile::fake()->createWithContent('big.pdf', "%PDF-1.4\n%%EOF");
    ftruncate($file->tempFile, 21 * 1024 * 1024);

    return $file->size(21 * 1024);
}

function r3Service(ServiceFormProfile $profile = ServiceFormProfile::LPJ): ServiceType
{
    $service = ServiceType::factory()->create(['form_profile' => $profile]);
    ServiceRequirement::factory()->for($service)->create(['name' => 'Dokumen lengkap', 'document_code' => 'LENGKAP', 'allowed_extensions' => ['pdf']]);
    ServiceWorkflowStep::factory()->for($service)->create();

    return $service;
}

function r3Student(): User
{
    return User::factory()->create()->assignRole('mahasiswa');
}

function r3Admin(): User
{
    return User::factory()->create()->assignRole('super_admin');
}

function r3Submit(ServiceType $service, User $student, array $data = [], bool $send = true): Submission
{
    $metadata = $service->form_profile === ServiceFormProfile::LPJ ? ['activity_date' => '2026-10-08'] : ['ormawa_id' => Ormawa::factory()->create(['is_active' => true])->id];

    return app(CreateSubmissionAction::class)->execute($service, array_replace(['title' => 'Kegiatan mahasiswa'], $metadata, $data), [$service->requirements()->firstOrFail()->id => r3Pdf()], $student, $send);
}

function r3CompletedSk(?User $student = null, ?User $admin = null): Submission
{
    $root = r3Submit(r3Service(ServiceFormProfile::ORMAWA_SK), $student ?? r3Student());

    return app(VerifySubmissionAction::class)->execute($root, $admin ?? r3Admin());
}

function r3Output(Submission $root, User $admin, bool $released = false): SubmissionOutputFile
{
    return app(UploadSubmissionOutputAction::class)->execute($root, $admin, r3Pdf('issued.pdf'), ['document_number' => 'SK/2026/001', 'document_date' => '2026-10-08', 'is_released' => $released]);
}

beforeEach(function () {
    Storage::fake('submissions');
    Http::preventStrayRequests();
});

test('administrator configures supported profiles without depending on service names', function (ServiceFormProfile $profile) {
    $admin = r3Admin();
    $service = ServiceType::factory()->create(['name' => 'Nama bebas']);
    $this->actingAs($admin)->put(route('services.update', $service), $service->only(['division_id', 'code', 'name', 'slug', 'description', 'allow_guest', 'is_confidential', 'is_active']) + ['form_profile' => $profile->value])->assertSessionHasNoErrors();
    expect($service->fresh()->form_profile)->toBe($profile);
    $this->get(route('services.edit', $service))->assertOk()->assertSee('Bentuk formulir');
})->with([ServiceFormProfile::LPJ, ServiceFormProfile::ORMAWA_SK]);

test('profiles reject external and guest configuration through direct model writes', function (ServiceFormProfile $profile, array $override) {
    expect(fn () => ServiceType::factory()->create(['form_profile' => $profile] + $override))->toThrow(ValidationException::class);
})->with([
    [ServiceFormProfile::LPJ, ['allow_guest' => true]],
    [ServiceFormProfile::ORMAWA_SK, ['allow_guest' => true]],
    [ServiceFormProfile::LPJ, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.test/form']],
    [ServiceFormProfile::ORMAWA_SK, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.test/form']],
]);

test('service profiles and submission snapshots cannot be rewritten after intake', function () {
    $service = r3Service();
    $root = r3Submit($service, r3Student(), [], false);
    expect($root->form_profile)->toBe(ServiceFormProfile::LPJ)->and($root->submission_method)->toBe(ServiceSubmissionMethod::INTERNAL);
    expect(fn () => $service->update(['form_profile' => ServiceFormProfile::STANDARD]))->toThrow(ValidationException::class);
    expect(fn () => $root->update(['form_profile' => ServiceFormProfile::STANDARD]))->toThrow(ValidationException::class);
    expect(fn () => $root->fresh()->update(['submission_method' => ServiceSubmissionMethod::EXTERNAL_LINK]))->toThrow(ValidationException::class);
});

test('LPJ rejects absent or split and non PDF requirement configurations', function () {
    $empty = ServiceType::factory()->create(['form_profile' => ServiceFormProfile::LPJ]);
    expect(fn () => app(CreateSubmissionAction::class)->execute($empty, ['title' => 'Draf'], [], r3Student(), false))->toThrow(ValidationException::class);
    $service = r3Service();
    expect(fn () => ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]))->toThrow(ValidationException::class);
    $requirement = $service->requirements()->firstOrFail();
    expect(fn () => $requirement->update(['allowed_extensions' => ['pdf', 'docx']]))->toThrow(ValidationException::class);
    expect(fn () => $requirement->fresh()->update(['is_required' => false]))->toThrow(ValidationException::class);
    expect(fn () => $requirement->fresh()->update(['max_size_mb' => 21]))->toThrow(ValidationException::class);
});

test('LPJ supports individual committee or other applicants without ORMAWA', function (string $type) {
    $student = r3Student();
    $service = r3Service();
    $root = r3Submit($service, $student, ['submitter_type' => $type, 'submitter_label' => 'Panitia Pelaksana']);
    expect($root->ormawa_id)->toBeNull()->and($root->submitter_label)->toBe($type === 'MAHASISWA' ? $student->name : 'Panitia Pelaksana')
        ->and($root->files()->count())->toBe(1)->and($root->activity_date->format('Y-m-d'))->toBe('2026-10-08');
    $this->actingAs($student)->get(route('submissions.show', $root))->assertOk()->assertSee('Tanggal kegiatan');
})->with(['MAHASISWA', 'PANITIA', 'LAINNYA', 'ORMAWA']);

test('LPJ requires date label and PDF on sending but permits a repairable draft', function () {
    $student = r3Student();
    $service = r3Service();
    $this->actingAs($student)->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Draf kegiatan', 'intent' => 'draft'])->assertSessionHasNoErrors();
    $root = Submission::sole();
    $this->postJson(route('submissions.submit', $root))->assertUnprocessable()->assertJsonValidationErrors('activity_date');
    $this->put(route('submissions.metadata', $root), ['title' => 'Kegiatan lengkap', 'activity_date' => '2026-10-08', 'submitter_type' => 'PANITIA', 'submitter_label' => 'Panitia Mandiri'])->assertSessionHasNoErrors();
    $this->postJson(route('submissions.submit', $root))->assertUnprocessable();
    $this->post(route('submissions.files.store', $root), ['service_requirement_id' => $service->requirements()->firstOrFail()->id, 'file' => r3Pdf()])->assertSessionHasNoErrors();
    $this->post(route('submissions.submit', $root))->assertSessionHasNoErrors();
    expect($root->fresh()->status)->toBe('SUBMITTED')->and($root->fresh()->title)->toBe('Kegiatan lengkap');
    $this->put(route('submissions.metadata', $root), ['title' => 'Rewrite'])->assertForbidden();
    expect(fn () => $root->fresh()->update(['activity_date' => '2026-11-01']))->toThrow(ValidationException::class);
});

test('LPJ file content extension and size are enforced on requests and direct actions', function (string $bad) {
    $service = r3Service();
    $student = r3Student();
    $upload = match ($bad) {
        'extension' => r3Pdf('fake.txt'),
        'signature' => UploadedFile::fake()->createWithContent('fake.pdf', 'This is not PDF'),
        'size' => r3OversizedPdf(),
    };
    $this->actingAs($student)->postJson(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Kegiatan', 'activity_date' => '2026-10-08', 'intent' => 'submit', 'files' => [$service->requirements()->firstOrFail()->id => $upload]])->assertUnprocessable();
    expect(fn () => app(CreateSubmissionAction::class)->execute($service, ['title' => 'Kegiatan', 'activity_date' => '2026-10-08'], [$service->requirements()->firstOrFail()->id => $upload], $student, true))->toThrow(ValidationException::class);
    expect(Submission::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['extension', 'signature', 'size']);

test('special metadata rejects invalid ORMAWA and applicant fields', function (array $metadata) {
    expect(fn () => r3Submit(r3Service(), r3Student(), $metadata))->toThrow(ValidationException::class);
})->with([
    [['ormawa_id' => 999999]], [['activity_date' => '2026-02-31']],
    [['submitter_type' => 'INVALID']], [['submitter_type' => 'PANITIA', 'submitter_label' => '']],
]);

test('LPJ historical ORMAWA and applicant snapshot survive master changes', function () {
    $org = Ormawa::factory()->create(['is_active' => true]);
    $student = r3Student();
    $admin = r3Admin();
    $root = r3Submit(r3Service(), $student, ['ormawa_id' => $org->id]);
    $label = $root->submitter_label;
    $org->update(['is_active' => false]);
    $student->update(['name' => 'Nama baru']);
    app(VerifySubmissionAction::class)->execute($root, $admin);
    expect($root->fresh()->ormawa_id)->toBe($org->id)->and($root->fresh()->submitter_label)->toBe($label)->and(AdministrativeDocumentEntry::count())->toBe(1);
    $this->actingAs($admin)->get(route('administrative-archive.index'))->assertOk()->assertSee($org->name)->assertSee($label);
    expect(fn () => r3Submit(r3Service(), $student, ['ormawa_id' => $org->id]))->toThrow(ValidationException::class);
});

test('LPJ revisions reuse configured workflow versions and index only the completed current PDF', function () {
    $student = r3Student();
    $admin = r3Admin();
    $service = r3Service();
    ServiceWorkflowStep::factory()->for($service)->create(['step_order' => 7, 'role_key' => 'kepala_bagian', 'name' => 'Tinjauan khusus']);
    $head = User::factory()->create(['division_id' => $service->division_id])->assignRole('kepala_bagian');
    $root = r3Submit($service, $student);
    $requirement = $service->requirements()->firstOrFail();
    app(RequestSubmissionRevisionAction::class)->execute($root, $admin, 'Lengkapi PDF', [$requirement->id]);
    expect(AdministrativeDocumentEntry::count())->toBe(0);
    app(UploadSubmissionFileAction::class)->execute($root, $requirement->id, r3Pdf('revised.pdf'), $student);
    expect($root->fresh()->status)->toBe('REVISED');
    app(ApproveSubmissionStepAction::class)->execute($root, $admin);
    expect($root->fresh()->currentWorkflowStep->step_order)->toBe(7)->and(AdministrativeDocumentEntry::count())->toBe(0);
    app(ApproveSubmissionStepAction::class)->execute($root, $head);
    $entry = AdministrativeDocumentEntry::sole();
    $current = $root->files()->where('is_current', true)->sole();
    expect($root->fresh()->status)->toBe('COMPLETED')->and($root->files()->count())->toBe(2)->and($entry->submission_file_id)->toBe($current->id)
        ->and(Storage::disk('submissions')->allFiles())->toHaveCount(2)->and(ReportArchive::count())->toBe(0);
    app(SyncAdministrativeDocumentsAction::class)->execute($root, $head);
    expect(AdministrativeDocumentEntry::count())->toBe(1);
    $this->actingAs($head)->get(route('administrative-archive.download', $entry))->assertRedirect(route('submissions.files.download', $current));
    $this->get(route('submissions.files.download', $current))->assertOk();
});

test('SK requires active ORMAWA on initial sending and keeps configurable applicant files', function () {
    $student = r3Student();
    $service = r3Service(ServiceFormProfile::ORMAWA_SK);
    ServiceRequirement::factory()->for($service)->create(['document_code' => 'SUSUNAN', 'name' => 'Susunan pengurus']);
    $this->actingAs($student)->get(route('submissions.create', ['service_type_id' => $service->id]))->assertOk()->assertSee('Susunan pengurus')->assertSee('ORMAWA (wajib sebelum dikirim)');
    $this->postJson(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'SK', 'intent' => 'submit'])->assertUnprocessable()->assertJsonValidationErrors('ormawa_id');
    $inactive = Ormawa::factory()->create(['is_active' => false]);
    $this->postJson(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'SK', 'ormawa_id' => $inactive->id, 'intent' => 'submit'])->assertUnprocessable()->assertJsonValidationErrors('ormawa_id');
    $org = Ormawa::factory()->create(['is_active' => true]);
    $files = $service->requirements()->get()->mapWithKeys(fn ($req) => [$req->id => r3Pdf()])->all();
    $root = app(CreateSubmissionAction::class)->execute($service, ['title' => 'SK', 'ormawa_id' => $org->id], $files, $student, true);
    $org->update(['is_active' => false]);
    app(VerifySubmissionAction::class)->execute($root, r3Admin());
    expect($root->fresh()->status)->toBe('COMPLETED')->and($root->files()->count())->toBe(2)->and(AdministrativeDocumentEntry::count())->toBe(0);
});

test('SK outputs remain distinct private retained versions with explicit current release', function () {
    $student = r3Student();
    $admin = r3Admin();
    $root = r3CompletedSk($student, $admin);
    $first = r3Output($root, $admin);
    expect($root->files()->count())->toBe(1)->and($first->file_path)->toMatch('/^outputs\/\d+\/[a-f0-9]{40}\.pdf$/');
    $this->actingAs($student)->get(route('submissions.show', $root))->assertOk()->assertDontSee('SK/2026/001');
    $this->get(route('submissions.outputs.download', $first))->assertForbidden();
    app(ReleaseSubmissionOutputAction::class)->execute($first, $admin, true);
    $this->get(route('submissions.outputs.download', $first))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $second = r3Output($root, $admin);
    $this->get(route('submissions.outputs.download', $first))->assertForbidden();
    $this->get(route('submissions.outputs.download', $second))->assertForbidden();
    app(ReleaseSubmissionOutputAction::class)->execute($second, $admin, true);
    $this->get(route('submissions.outputs.download', $second))->assertOk();
    app(ReleaseSubmissionOutputAction::class)->execute($second, $admin, false);
    $this->get(route('submissions.outputs.download', $second))->assertForbidden();
    $this->actingAs($admin)->get(route('submissions.outputs.download', $first))->assertOk();
    $this->get(route('submissions.show', $root))->assertOk()->assertSee('SK resmi terbit')->assertSee('SK/2026/001');
    expect($first->fresh()->is_current)->toBeFalse()->and($second->is_current)->toBeTrue()->and(AdministrativeDocumentEntry::count())->toBe(2)
        ->and(Storage::disk('submissions')->allFiles())->toHaveCount(3)->and(ReportArchive::count())->toBe(0);
    foreach ([$first, $second] as $file) {
        Storage::disk('submissions')->assertExists($file->file_path);
    }
    app(SyncAdministrativeDocumentsAction::class)->execute($root, $admin);
    expect(AdministrativeDocumentEntry::count())->toBe(2);
});

test('only authorized staff can issue or release SK documents', function (string $role) {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $output = r3Output($root, $admin);
    $actor = $role === 'mahasiswa' ? $root->user : User::factory()->create(['division_id' => $root->division_id])->assignRole($role);
    $actor->givePermissionTo('verify-submission');
    $this->actingAs($actor)->post(route('submissions.outputs.store', $root), ['file' => r3Pdf(), 'document_number' => 'X', 'document_date' => '2026-10-08', 'is_released' => true])->assertForbidden();
    $this->put(route('submissions.outputs.release', $output), ['is_released' => true])->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('outputs cannot be attached to unfinished or ordinary submissions', function (string $kind) {
    $service = r3Service($kind === 'LPJ' ? ServiceFormProfile::LPJ : ServiceFormProfile::ORMAWA_SK);
    $admin = r3Admin();
    $root = r3Submit($service, r3Student());
    if ($kind === 'LPJ') {
        app(VerifySubmissionAction::class)->execute($root, $admin);
    }
    expect(fn () => r3Output($root->fresh(), $admin))->toThrow(AuthorizationException::class);
})->with(['unfinished', 'LPJ']);

test('output requests reject forged ownership and unsafe content', function (string $field, mixed $value) {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $this->actingAs($admin)->postJson(route('submissions.outputs.store', $root), ['file' => r3Pdf(), 'document_number' => 'X', 'document_date' => '2026-10-08', 'is_released' => false, $field => $value])->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(SubmissionOutputFile::count())->toBe(0);
})->with([['submission_id', 999], ['uploaded_by', 999], ['file_path', 'public/test.pdf'], ['version', 99], ['is_current', true], ['output_code', 'ANY']]);

test('output validation enforces PDF and valid administrative metadata', function (string $invalid) {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $file = $invalid === 'pdf' ? UploadedFile::fake()->createWithContent('bad.pdf', 'fake PDF') : r3Pdf();
    $data = ['document_number' => 'X', 'document_date' => '2026-10-08', 'is_released' => false];
    if ($invalid === 'number') {
        $data['document_number'] = '';
    }
    if ($invalid === 'date') {
        $data['document_date'] = '2026-02-31';
    }
    expect(fn () => app(UploadSubmissionOutputAction::class)->execute($root, $admin, $file, $data))->toThrow(ValidationException::class);
    expect(SubmissionOutputFile::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toHaveCount(1);
})->with(['pdf', 'number', 'date']);

test('failed output audit rolls back versions archive rows history and newly stored bytes', function () {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $first = r3Output($root, $admin, true);
    $before = Storage::disk('submissions')->allFiles();
    $historyCount = $root->histories()->count();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => r3Output($root, $admin))->toThrow(RuntimeException::class);
    expect(SubmissionOutputFile::count())->toBe(1)->and($first->fresh()->is_current)->toBeTrue()->and($first->fresh()->is_released)->toBeTrue()
        ->and(AdministrativeDocumentEntry::count())->toBe(1)->and($root->histories()->count())->toBe($historyCount)
        ->and(Storage::disk('submissions')->allFiles())->toBe($before);
});

test('database constraints enforce one current output and exactly one owned archive source', function () {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $file = r3Output($root, $admin);
    $attributes = $file->getAttributes();
    unset($attributes['id'], $attributes['current_submission_id']);
    $attributes['version'] = 99;
    $attributes['file_path'] = 'outputs/'.$root->id.'/'.str_repeat('a', 40).'.pdf';
    expect(fn () => DB::transaction(fn () => DB::table('submission_output_files')->insert($attributes)))->toThrow(QueryException::class);
    $entry = AdministrativeDocumentEntry::sole()->getAttributes();
    unset($entry['id']);
    $entry['submission_output_file_id'] = null;
    expect(fn () => DB::transaction(fn () => DB::table('administrative_document_entries')->insert($entry)))->toThrow(QueryException::class);
    $other = r3CompletedSk(null, $admin);
    $foreign = r3Output($other, $admin);
    $entry['submission_id'] = $root->id;
    $entry['submission_output_file_id'] = $foreign->id;
    DB::table('administrative_document_entries')->where('submission_output_file_id', $foreign->id)->delete();
    expect(fn () => DB::transaction(fn () => DB::table('administrative_document_entries')->insert($entry)))->toThrow(QueryException::class);
});

test('normal output and archive identity mutations are blocked and deactivation preserves bytes', function () {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $output = r3Output($root, $admin);
    $entry = AdministrativeDocumentEntry::sole();
    expect(fn () => $output->update(['document_number' => 'Changed']))->toThrow(LogicException::class);
    expect(fn () => $output->fresh()->delete())->toThrow(LogicException::class);
    expect(fn () => $entry->update(['document_date' => '2026-11-01']))->toThrow(LogicException::class);
    expect(fn () => $entry->fresh()->delete())->toThrow(LogicException::class);
    $this->actingAs($admin)->put(route('administrative-archive.update', $entry), ['is_active' => false])->assertRedirect();
    $this->get(route('administrative-archive.index'))->assertOk()->assertDontSee('SK/2026/001');
    $this->get(route('administrative-archive.index', ['is_active' => 0]))->assertOk()->assertSee('SK/2026/001');
    app(SyncAdministrativeDocumentsAction::class)->execute($root, $admin);
    expect($entry->fresh()->is_active)->toBeFalse()->and(AdministrativeDocumentEntry::count())->toBe(1);
    Storage::disk('submissions')->assertExists($output->file_path);
});

test('archives deny guests and students even with administrative capabilities', function () {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $file = r3Output($root, $admin);
    $entry = AdministrativeDocumentEntry::sole();
    $this->get(route('administrative-archive.index'))->assertRedirect(route('login'));
    $this->get(route('administrative-archive.download', $entry))->assertRedirect(route('login'));
    $root->user->givePermissionTo(['view-all-report-archive', 'manage-settings']);
    $this->actingAs($root->user)->get(route('administrative-archive.index'))->assertForbidden();
    $this->get(route('administrative-archive.download', $entry))->assertForbidden();
    $this->put(route('administrative-archive.update', $entry), ['is_active' => false])->assertForbidden();
    $this->actingAs(r3Student())->get(route('submissions.outputs.download', $file))->assertForbidden();
});

test('archives retain division and source confidentiality restrictions before applying filters', function () {
    $admin = r3Admin();
    $own = r3CompletedSk(null, $admin);
    r3Output($own, $admin);
    $foreign = r3CompletedSk(null, $admin);
    $foreign->serviceType->update(['name' => 'Foreign secret']);
    $otherOutput = r3Output($foreign, $admin);
    $otherEntry = AdministrativeDocumentEntry::where('submission_id', $foreign->id)->sole();
    $head = User::factory()->create(['division_id' => $own->division_id])->assignRole('kepala_bagian');
    $this->actingAs($head)->get(route('administrative-archive.index'))->assertOk()->assertSee($own->title)->assertDontSee($foreign->ormawa->name);
    $this->get(route('administrative-archive.index', ['ormawa_id' => $foreign->ormawa_id]))->assertOk()->assertDontSee($foreign->title);
    $this->get(route('administrative-archive.download', $otherEntry))->assertForbidden();
    $this->get(route('submissions.outputs.download', $otherOutput))->assertForbidden();
    $head->assignRole('super_admin');
    $this->get(route('administrative-archive.download', $otherEntry))->assertForbidden();
    $foreign->serviceType->update(['is_confidential' => true]);
    foreach ([$admin, User::factory()->create()->assignRole('kepala_lpka')] as $actor) {
        $this->actingAs($actor)->get(route('administrative-archive.index'))->assertOk()->assertDontSee($foreign->ormawa->name);
        $this->get(route('administrative-archive.download', $otherEntry))->assertForbidden();
    }
});

test('inactive mixed role and revoked capability accounts fail R3 authorization', function (string $restriction) {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $file = r3Output($root, $admin);
    match ($restriction) {
        'inactive' => $admin->update(['is_active' => false]),
        'student' => $admin->assignRole('mahasiswa'),
        'revoked' => $admin->roles()->first()->revokePermissionTo('verify-submission'),
    };
    $this->actingAs($admin)->put(route('submissions.outputs.release', $file), ['is_released' => true])->assertForbidden();
})->with(['inactive', 'student', 'revoked']);

test('archive filters pagination safe audit and public nondisclosure reuse authoritative references', function () {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    for ($i = 0; $i < 21; $i++) {
        r3Output($root, $admin);
    }
    $this->actingAs($admin);
    DB::enableQueryLog();
    $response = $this->actingAs($admin)->get(route('administrative-archive.index', ['kind' => 'SK_KEPENGURUSAN', 'year' => 2026, 'ormawa_id' => $root->ormawa_id, 'title' => 'Kegiatan', 'submitter' => $root->submitter_label, 'status' => 'COMPLETED']));
    $response->assertOk();
    expect(count(DB::getQueryLog()))->toBeLessThan(35);
    DB::disableQueryLog();
    expect($response->viewData('entries')->count())->toBe(20)->and($response->viewData('entries')->total())->toBe(21);
    $detail = $this->get(route('submissions.show', $root))->assertOk();
    expect($detail->viewData('outputs')->count())->toBe(20)->and($detail->viewData('outputs')->total())->toBe(21);
    $studentDetail = $this->actingAs($root->user)->get(route('submissions.show', $root))->assertOk();
    expect($studentDetail->viewData('outputs')->total())->toBe(0);
    $this->actingAs($admin);
    $this->get(route('administrative-archive.index', ['year' => 2025]))->assertOk()->assertDontSee('SK/2026/001');
    $this->get(route('administrative-archive.index', ['status' => 'DRAFT']))->assertSessionHasErrors('status');
    $file = $root->outputFiles()->firstOrFail();
    foreach (AuditLog::where('event', 'like', 'SUBMISSION_OUTPUT_%')->get() as $audit) {
        expect(array_keys($audit->metadata ?? []))->each->toBeIn(['version', 'is_active']);
        expect(json_encode($audit->metadata))->not->toContain('SK/2026/001')->not->toContain($file->file_path);
    }
    $this->get('/')->assertOk()->assertDontSee('Arsip Administrasi')->assertDontSee('SK/2026/001');
    Http::assertNothingSent();
});

test('output namespace validation rejects corrupted private paths', function () {
    $admin = r3Admin();
    $root = r3CompletedSk(null, $admin);
    $file = r3Output($root, $admin);
    DB::table('submission_output_files')->where('id', $file->id)->update(['file_path' => 'submissions/'.$root->id.'/secret.pdf']);
    $this->actingAs($admin)->get(route('submissions.outputs.download', $file))->assertNotFound();
});

test('R3 additive migrations preserve populated legacy fields and can resume forward', function () {
    config(['database.connections.r3_legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    $original = DB::getDefaultConnection();
    DB::setDefaultConnection('r3_legacy');
    $connection = DB::connection('r3_legacy');
    $schema = $connection->getSchemaBuilder();
    try {
        foreach (['users', 'ormawas'] as $table) {
            $schema->create($table, fn (Blueprint $blueprint) => $blueprint->id());
        }
        $schema->create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        $schema->create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->string('tracking_code');
        });
        $schema->create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->string('file_path');
            $table->boolean('is_current');
        });
        $connection->table('service_types')->insert(['id' => 1, 'name' => 'Layanan historis']);
        $connection->table('submissions')->insert(['id' => 1, 'service_type_id' => 1, 'tracking_code' => 'LPKA-2026-OLD']);
        $connection->table('submission_files')->insert(['id' => 1, 'submission_id' => 1, 'file_path' => 'submissions/1/original.pdf', 'is_current' => true]);
        $before = [];
        foreach (['service_types', 'submissions', 'submission_files'] as $table) {
            $before[$table] = (array) $connection->table($table)->sole();
        }
        for ($run = 0; $run < 2; $run++) {
            foreach (['000004_add_submission_profiles_and_activity_metadata', '000005_create_submission_output_files_table', '000006_create_administrative_document_entries_table'] as $name) {
                $migration = require database_path('migrations/2026_10_08_'.$name.'.php');
                $migration->up();
            }
        }
        foreach ($before as $table => $row) {
            expect((array) $connection->table($table)->select(array_keys($row))->sole())->toBe($row);
        }
        $legacy = $connection->table('submissions')->sole();
        expect($legacy->form_profile)->toBe('STANDARD')->and($legacy->submission_method)->toBe('INTERNAL')
            ->and($legacy->activity_date)->toBeNull()->and($legacy->ormawa_id)->toBeNull()->and($legacy->submitter_label)->toBeNull()
            ->and($connection->table('service_types')->value('form_profile'))->toBe('STANDARD')
            ->and($connection->table('submission_output_files')->count())->toBe(0)->and($connection->table('administrative_document_entries')->count())->toBe(0);
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('r3_legacy');
    }
});

test('only administrator can configure profiles even with a directly granted capability', function (string $role) {
    $service = ServiceType::factory()->create();
    $actor = User::factory()->create(['division_id' => $service->division_id])->assignRole($role)->givePermissionTo('manage-services');
    $this->actingAs($actor)->put(route('services.update', $service), $service->only(['division_id', 'code', 'name', 'slug', 'description', 'allow_guest', 'is_confidential', 'is_active']) + ['form_profile' => 'LPJ'])->assertForbidden();
    expect($service->fresh()->form_profile)->toBe(ServiceFormProfile::STANDARD);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('LPJ title and private file ownership remain enforced', function () {
    $service = r3Service();
    $student = r3Student();
    expect(fn () => r3Submit($service, $student, ['title' => '']))->toThrow(ValidationException::class);
    $root = r3Submit($service, $student);
    $file = $root->files()->sole();
    $this->get(route('submissions.files.download', $file))->assertRedirect(route('login'));
    $this->actingAs(r3Student())->get(route('submissions.files.download', $file))->assertForbidden();
    $this->actingAs($student)->get(route('submissions.files.download', $file))->assertOk();
    $this->post(route('submissions.files.store', $root), ['service_requirement_id' => $service->requirements()->firstOrFail()->id, 'file' => r3Pdf()])->assertForbidden();
    expect($root->files()->count())->toBe(1);
});

test('responsible head can read confidential LPJ archive while institution roles cannot', function () {
    $service = ServiceType::factory()->create(['form_profile' => ServiceFormProfile::LPJ, 'is_confidential' => true]);
    ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf']]);
    ServiceWorkflowStep::factory()->for($service)->create(['role_key' => 'kepala_bagian']);
    $head = User::factory()->create(['division_id' => $service->division_id])->assignRole('kepala_bagian');
    $root = r3Submit($service, r3Student());
    app(ApproveSubmissionStepAction::class)->execute($root, $head);
    $entry = AdministrativeDocumentEntry::sole();
    $this->actingAs($head)->get(route('administrative-archive.download', $entry))->assertRedirect();
    $this->get(route('administrative-archive.index'))->assertOk()->assertSee($root->title);
    foreach ([r3Admin(), User::factory()->create()->assignRole('kepala_lpka')] as $actor) {
        $this->actingAs($actor)->get(route('administrative-archive.index'))->assertOk()->assertDontSee($root->title);
        $this->get(route('administrative-archive.download', $entry))->assertForbidden();
    }
});

test('literal archive title filters behave consistently for percent underscore and escape characters', function () {
    $admin = r3Admin();
    $root = r3Submit(r3Service(), r3Student(), ['title' => 'LPJ 100%_selesai!']);
    app(VerifySubmissionAction::class)->execute($root, $admin);
    $this->actingAs($admin)->get(route('administrative-archive.index', ['title' => '100%_selesai!']))->assertOk()->assertSee($root->title);
    $this->get(route('administrative-archive.index', ['title' => '100%_lain!']))->assertOk()->assertDontSee($root->title);
});

test('SK applicant revision and custom reviewer sequence remain authoritative', function () {
    $student = r3Student();
    $admin = r3Admin();
    $service = r3Service(ServiceFormProfile::ORMAWA_SK);
    ServiceWorkflowStep::factory()->for($service)->create(['step_order' => 12, 'role_key' => 'kepala_lpka']);
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $root = r3Submit($service, $student);
    $requirement = $service->requirements()->firstOrFail();
    app(RequestSubmissionRevisionAction::class)->execute($root, $admin, 'Perbaiki susunan', [$requirement->id]);
    $root->ormawa->update(['is_active' => false]);
    app(UploadSubmissionFileAction::class)->execute($root, $requirement->id, r3Pdf(), $student);
    app(ApproveSubmissionStepAction::class)->execute($root, $admin);
    expect(fn () => r3Output($root->fresh(), $admin))->toThrow(AuthorizationException::class);
    $this->actingAs($student)->post(route('workflow.decide', $root), ['decision' => 'approved'])->assertForbidden();
    app(ApproveSubmissionStepAction::class)->execute($root, $head);
    r3Output($root->fresh(), $admin);
    expect($root->files()->count())->toBe(2)->and($root->approvals()->count())->toBe(3)->and(AdministrativeDocumentEntry::count())->toBe(1);
});

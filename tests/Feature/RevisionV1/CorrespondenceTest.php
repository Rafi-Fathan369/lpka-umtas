<?php

use App\Actions\Correspondence\CreateLetterAgendaAction;
use App\Actions\Correspondence\DisposeLetterAction;
use App\Actions\Correspondence\ReceiveLetterAction;
use App\Actions\Correspondence\UpdateLetterAction;
use App\Actions\Submissions\CompleteSubmissionAction;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SyncAdministrativeDocumentsAction;
use App\Enums\AdministrativeDocumentKind;
use App\Enums\AgendaVisibility;
use App\Enums\LetterSenderOrigin;
use App\Enums\ServiceFormProfile;
use App\Models\AdministrativeDocumentEntry;
use App\Models\Agenda;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\LetterDetail;
use App\Models\LetterDisposition;
use App\Models\Ormawa;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Ai\KnowledgeCatalog;
use App\Services\Audit\AuditRecorder;
use App\Services\Correspondence\CorrespondenceIntake;
use App\Services\Correspondence\LetterAccess;
use App\Services\Submissions\SubmissionAccessQuery;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('submissions');
    Storage::fake('agenda_attachments');
    $this->travelTo(CarbonImmutable::parse('2026-10-08 08:00', 'Asia/Jakarta'));
    $this->service = ServiceType::factory()->create(['form_profile' => 'CORRESPONDENCE', 'submission_method' => 'INTERNAL', 'allow_guest' => true, 'is_confidential' => false]);
    $this->service->requirements()->create(['name' => 'Surat resmi', 'document_code' => 'SURAT', 'is_required' => true, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'sort_order' => 1]);
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->head = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
});

function r5Payload(array $extra = []): array
{
    return array_replace(['sender_name' => 'Pengirim privat', 'sender_origin' => 'INSTANSI_LUAR', 'organization_name' => 'Instansi contoh', 'email' => 'surat@example.test', 'subject' => 'Perihal privat', 'note' => 'Keterangan privat'], $extra);
}
function r5Pdf(string $name = 'surat.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
}
function r5Letter(array $extra = []): array
{
    $receipt = app(ReceiveLetterAction::class)->execute(r5Payload($extra), r5Pdf());

    return [Submission::where('tracking_code', $receipt->trackingCode)->firstOrFail()->letterDetail, $receipt];
}
function r5Assign(LetterDetail $letter, User $admin, User $recipient, string $note = 'Disposisi privat'): LetterDetail
{
    if (! $letter->fresh()->verified_at) {
        app(UpdateLetterAction::class)->execute($letter, $admin, 'verify');
    }
    app(DisposeLetterAction::class)->execute($letter, $admin, ['recipient_id' => $recipient->id, 'note' => $note]);

    return $letter->fresh();
}
function r5Finish(LetterDetail $letter, User $admin, User $recipient): LetterDetail
{
    r5Assign($letter, $admin, $recipient);
    app(UpdateLetterAction::class)->execute($letter, $recipient, 'process');
    app(UpdateLetterAction::class)->execute($letter, $recipient, 'handle', ['processing_note' => 'Hasil privat']);

    return app(UpdateLetterAction::class)->execute($letter, $admin, 'complete');
}
function r5AgendaData(array $extra = []): array
{
    return array_replace(['title' => 'Agenda ditinjau', 'category' => 'KEGIATAN', 'start_date' => '2026-10-09', 'start_time' => '09:00', 'visibility' => 'INTERNAL', 'is_active' => false], $extra);
}

test('public single PDF form navigation receipt and authenticated intake work without private ownership', function (bool $authenticated) {
    if ($authenticated) {
        $this->actingAs(User::factory()->create()->assignRole('mahasiswa'));
    }
    $this->get(route('public.letter-create'))->assertOk()->assertSee('Kirim Surat ke LPKA')->assertSee('name="file"', false)->assertDontSee('name="files', false)->assertDontSee('name="category"', false);
    $this->post(route('public.letter-store'), r5Payload(['file' => r5Pdf()]))->assertSessionHasNoErrors()->assertRedirect(route('public.letter-receipt'))->assertSessionHas('letter_receipt');
    $receipt = session('letter_receipt');
    $this->get(route('public.letter-receipt'))->assertOk()->assertSee('Surat berhasil dikirim.')->assertSee($receipt['tracking_code'])->assertSee($receipt['receipt_secret'])->assertHeader('Cache-Control', 'no-store, private');
    $root = Submission::firstOrFail();
    expect($root->user_id)->toBeNull()->and($root->status)->toBe('SUBMITTED')->and($root->form_profile)->toBe(ServiceFormProfile::CORRESPONDENCE)->and($root->current_workflow_step_id)->toBeNull()->and($root->files)->toHaveCount(1)->and($root->letterDetail->category)->toBeNull()->and($root->getAttribute('submitted_at'))->not->toBeNull();
    expect(Gate::forUser($this->admin)->allows('view', $root))->toBeTrue();
    expect($root->letterDetail->tracking_secret_hash)->toBe(hash('sha256', $receipt['receipt_secret']));
    Storage::disk('submissions')->assertExists($root->files->sole()->file_path);
    expect(Storage::disk('agenda_attachments')->allFiles())->toBe([]);
})->with([false, true]);

test('sender metadata contact alternatives and all centrally defined origins are supported', function (string $origin) {
    [$letter] = r5Letter(['sender_origin' => $origin, 'email' => null, 'phone' => '+62 81234567890']);
    expect($letter->sender_origin->value)->toBe($origin)->and($letter->organization_name)->toBe('Instansi contoh')->and($letter->submission->guest_nim)->toBeNull()->and($letter->submission->guest_phone)->toBe('+62 81234567890');
})->with(array_map(fn ($origin) => $origin->value, LetterSenderOrigin::cases()));

test('invalid public metadata is rejected by request and action', function (array $extra, string $field) {
    $this->postJson(route('public.letter-store'), r5Payload($extra + ['file' => r5Pdf()]))->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(fn () => app(ReceiveLetterAction::class)->execute(r5Payload($extra), r5Pdf()))->toThrow(ValidationException::class);
    expect(Submission::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with([
    [['sender_name' => ''], 'sender_name'], [['sender_name' => str_repeat('a', 256)], 'sender_name'], [['sender_origin' => 'super_admin'], 'sender_origin'], [['organization_name' => ''], 'organization_name'], [['email' => null, 'phone' => null], 'email'], [['email' => 'invalid'], 'email'], [['phone' => 'abc'], 'phone'], [['subject' => ''], 'subject'], [['ormawa_id' => 999999], 'ormawa_id'], [['note' => str_repeat('a', 10001)], 'note'], [['nim' => str_repeat('a', 51)], 'nim'],
]);

test('ORMAWA snapshot is preserved without granting membership or ownership', function () {
    $org = Ormawa::factory()->create(['is_active' => true]);
    [$letter] = r5Letter(['sender_origin' => 'ORMAWA', 'ormawa_id' => $org->id, 'organization_name' => null]);
    $snapshot = $org->name;
    $org->update(['name' => 'Nama baru']);
    expect($letter->fresh()->organization_name)->toBe($snapshot)->and($letter->submission->ormawa_id)->toBe($org->id)->and($letter->submission->user_id)->toBeNull();
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('correspondence.show', $letter))->assertForbidden();
    $org->update(['is_active' => false]);
    expect(fn () => r5Letter(['sender_origin' => 'ORMAWA', 'ormawa_id' => $org->id]))->toThrow(ValidationException::class);
});

test('exactly one valid private PDF is required', function (string $kind) {
    $data = r5Payload();
    if ($kind !== 'missing') {
        $data['file'] = match ($kind) {
            'text' => UploadedFile::fake()->createWithContent('letter.pdf', 'not a pdf'),
            'extension' => r5Pdf('letter.exe'), 'oversized' => r5Pdf()->size(20481),
            'array' => [r5Pdf(), r5Pdf()], default => r5Pdf(),
        };
    }
    if ($kind === 'extra') {
        $data['extra_pdf'] = r5Pdf();
    }
    $this->postJson(route('public.letter-store'), $data)->assertUnprocessable();
    expect(Submission::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['missing', 'text', 'extension', 'oversized', 'array', 'extra']);

test('client cannot choose privileged intake fields', function (string $field) {
    $this->postJson(route('public.letter-store'), r5Payload([$field => '1', 'file' => r5Pdf()]))->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(Submission::count())->toBe(0);
})->with(['category', 'status', 'division_id', 'user_id', 'service_type_id', 'tracking_code', 'tracking_secret_hash', 'file_path', 'recipient_id', 'files', 'attachments']);

test('profile resolver fails closed for missing disabled invalid and ambiguous configurations', function (string $kind) {
    if ($kind === 'disabled') {
        $this->service->update(['is_active' => false]);
    }
    if ($kind === 'division') {
        $this->service->division->update(['is_active' => false]);
    }
    if ($kind === 'missing-pdf') {
        $this->service->requirements()->delete();
    }
    if ($kind === 'external') {
        DB::table('service_types')->where('id', $this->service->id)->update(['submission_method' => 'EXTERNAL_LINK']);
    }
    if ($kind === 'ambiguous') {
        $other = ServiceType::factory()->create(['form_profile' => 'CORRESPONDENCE', 'allow_guest' => true, 'is_active' => false]);
        DB::table('service_types')->where('id', $other->id)->update(['is_active' => true]);
    }
    expect(app(CorrespondenceIntake::class)->service())->toBeNull();
    $this->get(route('public.letter-create'))->assertOk()->assertSee('belum tersedia');
    expect(fn () => r5Letter())->toThrow(ValidationException::class);
})->with(['disabled', 'division', 'missing-pdf', 'external', 'ambiguous']);

test('profile requires internal guest ordinary single PDF configuration and prevents generic workflow bypass', function () {
    expect(fn () => $this->service->update(['allow_guest' => false]))->toThrow(ValidationException::class);
    expect(fn () => $this->service->fresh()->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verify', 'is_required' => true]))->toThrow(ValidationException::class);
    expect(fn () => $this->service->fresh()->requirements()->create(['name' => 'Extra', 'document_code' => 'EXTRA', 'is_required' => true, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20]))->toThrow(ValidationException::class);
    expect(fn () => app(CreateSubmissionAction::class)->execute($this->service->fresh(), ['title' => 'Forged'], [], null, true))->toThrow(ValidationException::class);
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->get(route('submissions.create', ['service_type_id' => $this->service->id]))->assertNotFound();
});

test('public tracking uses unique immutable 96 bit codes and hashed one time receipt secrets', function () {
    [$first, $receipt] = r5Letter();
    [$second, $receipt2] = r5Letter();
    expect($receipt->trackingCode)->toMatch('/^SURAT-LPKA-2026-[A-F0-9]{24}$/D')->not->toBe($receipt2->trackingCode)->and($receipt->secret)->not->toBe($receipt2->secret);
    expect(fn () => $first->submission->update(['tracking_code' => $receipt2->trackingCode]))->toThrow(ValidationException::class);
    expect(fn () => $first->update(['organization_name' => 'Altered']))->toThrow(LogicException::class);
    expect($first->toJson())->not->toContain('tracking_secret_hash')->not->toContain($receipt->secret);
    $this->get(route('public.letter-receipt'))->assertNotFound();
});

test('tracking remains minimal through the entire human lifecycle', function () {
    [$letter, $receipt] = r5Letter();
    $check = function (string $status) use ($letter, $receipt): void {
        $response = $this->post(route('public.letter-track'), ['tracking_code' => $receipt->trackingCode, 'receipt_secret' => $receipt->secret])->assertOk()->assertSee($status);
        foreach (['Pengirim privat', 'Instansi contoh', 'surat@example.test', 'Perihal privat', 'Keterangan privat', 'Disposisi privat', 'Hasil privat', 'Catatan admin privat', 'surat.pdf', $letter->submission->files->sole()->file_path, $this->head->name, $receipt->secret] as $private) {
            $response->assertDontSee($private);
        }
        expect(array_keys($response->viewData('result')))->toBe(['tracking_code', 'received_at', 'status']);
    };
    $letter->submission->comments()->create(['user_id' => $this->admin->id, 'body' => 'Catatan admin privat', 'visibility' => 'INTERNAL']);
    $check('DITERIMA');
    r5Assign($letter, $this->admin, $this->head);
    $check('DIVERIFIKASI');
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'process');
    $check('DIPROSES');
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'handle', ['processing_note' => 'Hasil privat']);
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'complete');
    $check('SELESAI');
});

test('invalid secret and missing code have uniform non disclosure', function () {
    [$letter, $receipt] = r5Letter();
    $this->from(route('public.letter-tracking'))->post(route('public.letter-track'), ['tracking_code' => $receipt->trackingCode, 'receipt_secret' => str_repeat('a', 64)])->assertRedirect()->assertSessionHasErrors(['tracking_code' => 'Kode atau kunci tanda terima tidak valid.'])->assertSessionMissing('_old_input.receipt_secret');
    $this->post(route('public.letter-track'), ['tracking_code' => 'SURAT-LPKA-2026-'.str_repeat('F', 24), 'receipt_secret' => $receipt->secret])->assertSessionHasErrors(['tracking_code' => 'Kode atau kunci tanda terima tidak valid.']);
    $this->postJson(route('public.letter-track'), ['tracking_code' => (string) $letter->id, 'receipt_secret' => $receipt->secret])->assertUnprocessable();
    $this->postJson(route('guest-submissions.track'), ['tracking_code' => $receipt->trackingCode, 'identity' => 'surat@example.test'])->assertUnprocessable();
});

test('terminal exceptional states have truthful safe labels', function (string $state, string $label) {
    [$letter, $receipt] = r5Letter();
    $letter->submission->update(['status' => $state]);
    $this->post(route('public.letter-track'), ['tracking_code' => $receipt->trackingCode, 'receipt_secret' => $receipt->secret])->assertOk()->assertSee($label)->assertDontSee('SELESAI');
})->with([['REJECTED', 'DITOLAK'], ['REVISION_REQUIRED', 'PERLU PERBAIKAN']]);

test('public intake and tracking enforce separate abuse budgets', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson(route('public.letter-store'), [])->assertUnprocessable();
    }
    $this->postJson(route('public.letter-store'), [])->assertTooManyRequests();
    for ($i = 0; $i < 10; $i++) {
        $this->postJson(route('public.letter-track'), [])->assertUnprocessable();
    }
    $this->postJson(route('public.letter-track'), [])->assertTooManyRequests();
});

test('staff inbox detail PDF and former generic routes enforce current recipient parity', function () {
    [$letter] = r5Letter();
    $root = $letter->submission;
    $file = $root->files->sole();
    $this->get(route('correspondence.index', ['tab' => 'incoming']))->assertRedirect(route('login'));
    $student = User::factory()->create()->assignRole('mahasiswa')->givePermissionTo('view-submission', 'verify-submission');
    $this->actingAs($student)->get(route('correspondence.index', ['tab' => 'incoming']))->assertForbidden();
    $this->get(route('submissions.files.download', $file))->assertForbidden();
    $this->actingAs($this->admin)->get(route('correspondence.index', ['tab' => 'incoming']))->assertOk()->assertSee($root->tracking_code);
    $this->get(route('correspondence.show', $letter))->assertOk()->assertSee('Perihal privat');
    $this->get(route('submissions.files.download', $file))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('submissions.show', $root))->assertRedirect(route('correspondence.show', $letter));
    $this->get(route('submissions.history', $root))->assertRedirect(route('correspondence.show', $letter));
    $this->actingAs($this->head)->get(route('correspondence.show', $letter))->assertForbidden();
    r5Assign($letter, $this->admin, $this->head);
    $this->get(route('correspondence.show', $letter))->assertOk()->assertSee('Disposisi privat');
    expect(app(SubmissionAccessQuery::class)->visibleTo($this->head)->pluck('id')->all())->toContain($root->id);
    $other = User::factory()->create(['division_id' => $this->head->division_id])->assignRole('kepala_bagian');
    r5Assign($letter, $this->admin, $other, 'Catatan penerima baru');
    foreach ([route('correspondence.show', $letter), route('submissions.show', $root), route('submissions.history', $root), route('submissions.files.download', $file)] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->get(route('correspondence.index', ['tab' => 'incoming']))->assertOk()->assertDontSee($root->tracking_code);
    expect(app(SubmissionAccessQuery::class)->visibleTo($this->head)->pluck('id')->all())->not->toContain($root->id);
    $this->actingAs($other)->get(route('correspondence.show', $letter))->assertOk()->assertSee('Catatan penerima baru')->assertDontSee('Disposisi privat');
    $this->actingAs($this->admin)->get(route('correspondence.show', $letter))->assertOk()->assertSee('Disposisi privat')->assertSee('Catatan penerima baru');
    expect($letter->dispositions()->count())->toBe(2)->and($letter->dispositions()->where('is_active', true)->count())->toBe(1);
});

test('Kepala LPKA access requires an explicit current disposition', function () {
    [$letter] = r5Letter();
    $lpka = User::factory()->create()->assignRole('kepala_lpka');
    $this->actingAs($lpka)->get(route('correspondence.show', $letter))->assertForbidden();
    r5Assign($letter, $this->admin, $lpka);
    $this->get(route('correspondence.show', $letter))->assertOk();
    $this->post(route('correspondence.update', [$letter, 'process']))->assertRedirect();
    $this->post(route('correspondence.update', [$letter, 'classify']), ['category' => 'UNDANGAN'])->assertForbidden();
});

test('revoked account role division email and capability invalidate all recipient access', function (string $change) {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    if ($change === 'inactive') {
        $this->head->update(['is_active' => false]);
    }
    if ($change === 'role') {
        $this->head->removeRole('kepala_bagian');
    }
    if ($change === 'division') {
        $this->head->update(['division_id' => Division::factory()->create()->id]);
    }
    if ($change === 'division-inactive') {
        $this->head->division->update(['is_active' => false]);
    }
    if ($change === 'email') {
        $this->head->forceFill(['email_verified_at' => null])->save();
    }
    if ($change === 'mixed') {
        $this->head->assignRole('mahasiswa');
    }
    if ($change === 'permission') {
        $this->head->roles->first()->revokePermissionTo('review-division-submission');
    }
    $actor = $this->head->fresh();
    expect(Gate::forUser($actor)->allows('view', $letter->fresh()))->toBeFalse()->and(app(LetterAccess::class)->visibleTo($actor)->count())->toBe(0);
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $actor, 'process'))->toThrow(AuthorizationException::class);
})->with(['inactive', 'role', 'division', 'division-inactive', 'email', 'mixed', 'permission']);

test('invalid disposition recipient is never silently rerouted', function (string $kind) {
    [$letter] = r5Letter();
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'verify');
    $target = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole($kind === 'admin' ? 'super_admin' : ($kind === 'student' ? 'mahasiswa' : 'kepala_bagian'));
    if (! in_array($kind, ['admin', 'student'], true)) {
        DB::table('users')->where('id', $target->id)->update(['division_id' => $kind === 'no-division' ? null : $target->division_id]);
    }
    if ($kind === 'inactive') {
        $target->update(['is_active' => false]);
    }
    if ($kind === 'unverified') {
        $target->forceFill(['email_verified_at' => null])->save();
    }
    expect(fn () => app(DisposeLetterAction::class)->execute($letter, $this->admin, ['recipient_id' => $target->id]))->toThrow(ValidationException::class);
    expect($letter->dispositions()->count())->toBe(0);
})->with(['admin', 'student', 'no-division', 'inactive', 'unverified']);

test('classification is audited and cannot complete approve publish or create agenda', function (string $category) {
    [$letter] = r5Letter();
    $this->actingAs($this->admin)->post(route('correspondence.update', [$letter, 'classify']), ['category' => $category])->assertSessionHasNoErrors();
    expect($letter->fresh()->category->value)->toBe($category)->and($letter->submission->fresh()->status)->toBe('SUBMITTED')->and($letter->submission->approvals()->count())->toBe(0)->and(Agenda::count())->toBe(0)->and(AuditLog::where('event', 'LETTER_CLASSIFIED')->count())->toBe(1);
})->with(['UNDANGAN', 'PEMINJAMAN_RUANGAN', 'PERMOHONAN', 'PEMBERITAHUAN', 'REKOMENDASI', 'LAINNYA']);

test('completion requires verified active assignment processing handling and authorized administrator', function () {
    [$letter] = r5Letter();
    expect(fn () => app(CompleteSubmissionAction::class)->execute($letter->submission, $this->admin, 'SUBMITTED'))->toThrow(AuthorizationException::class);
    r5Assign($letter, $this->admin, $this->head);
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $this->admin, 'complete'))->toThrow(AuthorizationException::class);
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $this->head, 'handle'))->toThrow(AuthorizationException::class);
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'process');
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'handle');
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $this->head, 'complete'))->toThrow(AuthorizationException::class);
    $this->head->update(['division_id' => Division::factory()->create()->id]);
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $this->admin, 'complete'))->toThrow(AuthorizationException::class);
    $this->head->update(['division_id' => $letter->fresh()->assigned_division_id]);
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'complete');
    expect($letter->submission->fresh()->status)->toBe('COMPLETED')->and($letter->submission->approvals()->count())->toBe(0);
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $this->admin, 'complete'))->toThrow(AuthorizationException::class);
});

test('rerouting resets processing and database enforces one current disposition with immutable history', function () {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'process');
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'handle');
    $previous = $letter->fresh()->currentDisposition;
    $other = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    r5Assign($letter, $this->admin, $other);
    expect($previous->fresh()->is_active)->toBeFalse()->and($previous->fresh()->handled_at)->not->toBeNull()->and($letter->fresh()->processed_at)->toBeNull();
    expect(fn () => $previous->update(['note' => 'erase']))->toThrow(LogicException::class);
    expect(fn () => $previous->delete())->toThrow(LogicException::class);
    // Savepoint prevents the expected constraint failure from poisoning outer test transactions.
    expect(fn () => DB::transaction(fn () => DB::table('letter_dispositions')->insert(['letter_detail_id' => $letter->id, 'recipient_role' => 'kepala_bagian', 'recipient_id' => $other->id, 'division_id' => $other->division_id, 'is_active' => true])))->toThrow(QueryException::class);
});

test('client cannot arbitrarily mutate administrative status and heads cannot use generic approvals', function () {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    $this->actingAs($this->admin)->postJson(route('correspondence.update', [$letter, 'classify']), ['category' => 'UNDANGAN', 'status' => 'COMPLETED'])->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->actingAs($this->head)->post(route('workflow.verify', $letter->submission))->assertForbidden();
    $this->post(route('workflow.decide', $letter->submission), ['decision' => 'approved'])->assertForbidden();
    $this->post(route('submissions.comments.store', $letter->submission), ['body' => 'Forged', 'visibility' => 'INTERNAL'])->assertForbidden();
    expect($letter->submission->fresh()->status)->toBe('IN_REVIEW')->and($letter->submission->approvals()->count())->toBe(0);
});

test('only completed correspondence is indexed idempotently with original PDF and recipient archive isolation', function () {
    [$letter] = r5Letter();
    $root = $letter->submission;
    $file = $root->files->sole();
    $bytes = Storage::disk('submissions')->get($file->file_path);
    app(SyncAdministrativeDocumentsAction::class)->execute($root, $this->admin);
    expect(AdministrativeDocumentEntry::count())->toBe(0);
    r5Finish($letter, $this->admin, $this->head);
    app(SyncAdministrativeDocumentsAction::class)->execute($root, $this->admin);
    $entry = AdministrativeDocumentEntry::sole();
    expect($entry->kind)->toBe(AdministrativeDocumentKind::SURAT_MASUK)->and($entry->submission_file_id)->toBe($file->id)->and(Storage::disk('submissions')->allFiles())->toHaveCount(1)->and(Storage::disk('submissions')->get($file->file_path))->toBe($bytes);
    $this->actingAs($this->head)->get(route('administrative-archive.index'))->assertOk()->assertSee($root->title);
    $this->get(route('administrative-archive.download', $entry))->assertRedirect(route('submissions.files.download', $file));
    $other = User::factory()->create(['division_id' => $root->division_id])->assignRole('kepala_bagian');
    $this->actingAs($other)->get(route('administrative-archive.index'))->assertOk()->assertDontSee($root->title);
    $this->get(route('administrative-archive.download', $entry))->assertForbidden();
});

test('letter to agenda requires explicit reviewed save uses private defaults and preserves source', function () {
    [$letter] = r5Letter();
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'verify');
    $before = $letter->submission->getAttributes();
    $this->actingAs($this->admin)->get(route('correspondence.agenda', $letter))->assertOk()->assertDontSee('Perihal privat')->assertDontSee('Keterangan privat')->assertDontSee('name="file"', false);
    expect(Agenda::count())->toBe(0);
    $data = r5AgendaData();
    unset($data['visibility'], $data['is_active']);
    $this->post(route('correspondence.agenda.store', $letter), $data)->assertSessionHasNoErrors()->assertRedirect();
    $agenda = Agenda::sole();
    expect($agenda->source_submission_id)->toBe($letter->submission_id)->and($agenda->visibility)->toBe(AgendaVisibility::INTERNAL)->and($agenda->is_active)->toBeFalse()->and($agenda->currentFile)->toBeNull()->and($letter->submission->fresh()->getAttributes())->toBe($before);
    $this->get(route('correspondence.agenda', $letter))->assertRedirect(route('agendas.show', $agenda));
    $this->post(route('correspondence.agenda.store', $letter), $data)->assertRedirect(route('agendas.show', $agenda));
    expect(Agenda::count())->toBe(1)->and(Storage::disk('agenda_attachments')->allFiles())->toBe([]);
    $this->actingAs($this->head)->get(route('correspondence.agenda', $letter))->assertForbidden();
});

test('public agenda has no private source content relation ID PDF or disposition notes', function () {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    $agenda = app(CreateLetterAgendaAction::class)->execute($letter, $this->admin, r5AgendaData(['visibility' => 'PUBLIC', 'is_active' => true]));
    $this->get(route('public.agenda', $agenda))->assertOk()->assertSee('Agenda ditinjau')->assertDontSee('Perihal privat')->assertDontSee('Disposisi privat')->assertDontSee('surat.pdf')->assertDontSee($letter->submission->tracking_code)->assertViewHas('agenda', fn ($record) => ! array_key_exists('source_submission_id', $record->getAttributes()) && ! $record->relationLoaded('sourceSubmission'));
    $this->get(route('public.agenda-attachment', $agenda))->assertNotFound();
    expect($agenda->toJson())->not->toContain('source_submission_id');
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('submissions.files.download', $letter->submission->files->sole()))->assertForbidden();
});

test('source link is unique restrictive immutable and ordinary agendas remain unlinked', function () {
    [$letter] = r5Letter();
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'verify');
    $agenda = app(CreateLetterAgendaAction::class)->execute($letter, $this->admin, r5AgendaData());
    expect(fn () => $agenda->forceFill(['source_submission_id' => null])->save())->toThrow(LogicException::class);
    expect(Agenda::factory()->create()->source_submission_id)->toBeNull();
    expect(fn () => DB::transaction(fn () => DB::table('submissions')->where('id', $letter->submission_id)->delete()))->toThrow(QueryException::class);
    $agenda->delete();
    expect($letter->fresh())->not->toBeNull();
    expect(fn () => app(CreateLetterAgendaAction::class)->execute($letter, $this->admin, r5AgendaData()))->toThrow(ValidationException::class);
});

test('notifications are database only minimal and stale openings are denied', function () {
    [$letter] = r5Letter();
    $notification = $this->admin->notifications()->where('data->event', 'letter_received')->firstOrFail();
    $encoded = json_encode($notification->data);
    foreach (['Perihal privat', 'surat.pdf', 'surat@example.test', 'Pengirim privat', 'Keterangan privat'] as $private) {
        expect($encoded)->not->toContain($private);
    }
    r5Assign($letter, $this->admin, $this->head);
    $notice = $this->head->notifications()->latest()->firstOrFail();
    $lpka = User::factory()->create()->assignRole('kepala_lpka');
    r5Assign($letter, $this->admin, $lpka);
    $this->actingAs($this->head)->post(route('notifications.open', $notice->id))->assertForbidden();
    $this->actingAs($this->admin)->post(route('notifications.open', $notification->id))->assertRedirect(route('submissions.show', $letter->submission));
});

test('failed audit rolls back intake file disposition completion and linked agenda atomically', function () {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'process');
    app(UpdateLetterAction::class)->execute($letter, $this->head, 'handle');
    $count = Submission::count();
    $files = Storage::disk('submissions')->allFiles();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => r5Letter())->toThrow(RuntimeException::class);
    expect(Submission::count())->toBe($count)->and(Storage::disk('submissions')->allFiles())->toBe($files);
    expect(fn () => app(DisposeLetterAction::class)->execute($letter, $this->admin, ['recipient_id' => $this->head->id]))->toThrow(RuntimeException::class);
    expect($letter->dispositions()->count())->toBe(1)->and($letter->fresh()->currentDisposition->handled_at)->not->toBeNull();
    expect(fn () => app(UpdateLetterAction::class)->execute($letter, $this->admin, 'complete'))->toThrow(RuntimeException::class);
    expect($letter->submission->fresh()->status)->toBe('IN_REVIEW')->and(AdministrativeDocumentEntry::count())->toBe(0);
    expect(fn () => app(CreateLetterAgendaAction::class)->execute($letter, $this->admin, r5AgendaData()))->toThrow(RuntimeException::class);
    expect(Agenda::count())->toBe(0);
});

test('correspondence filters paginate escape wildcard input and never widen scope', function () {
    for ($i = 0; $i < 22; $i++) {
        r5Letter(['subject' => 'Paged '.$i]);
    }
    $this->actingAs($this->admin)->get(route('correspondence.index', ['tab' => 'incoming']))->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->total() === 22 && $rows->count() === 20);
    $this->get(route('correspondence.index', ['tab' => 'incoming', 'q' => '%']))->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->total() === 0);
    $this->get(route('correspondence.index', ['tab' => 'incoming', 'from' => '2026-10-08', 'to' => '2026-10-08', 'status' => 'SUBMITTED']))->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->total() === 22);
    $this->actingAs($this->head)->get(route('correspondence.index', ['tab' => 'incoming', 'q' => 'Paged']))->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->total() === 0);
});

test('namespace path tampering is rejected even for an authorized administrator', function () {
    [$letter] = r5Letter();
    $file = $letter->submission->files->sole();
    Storage::disk('submissions')->put('other.pdf', 'private');
    DB::table('submission_files')->where('id', $file->id)->update(['file_path' => 'other.pdf']);
    $this->actingAs($this->admin)->get(route('submissions.files.download', $file))->assertNotFound();
});

test('R5 migration retry preserves existing correspondence disposition and unlinked agendas', function () {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    $agenda = Agenda::factory()->create();
    foreach (['2026_10_08_000009_create_letter_details_table.php', '2026_10_08_000010_create_letter_dispositions_table.php', '2026_10_08_000011_add_source_submission_to_agendas.php'] as $name) {
        (require database_path('migrations/'.$name))->up();
    }
    expect(LetterDetail::count())->toBe(1)->and(LetterDisposition::count())->toBe(1)->and($agenda->fresh()->source_submission_id)->toBeNull()->and(Schema::hasColumn('agendas', 'source_submission_id'))->toBeTrue();
});

test('agenda source link checks independent authorization after rerouting', function () {
    [$letter] = r5Letter();
    r5Assign($letter, $this->admin, $this->head);
    $agenda = app(CreateLetterAgendaAction::class)->execute($letter, $this->admin, r5AgendaData(['visibility' => 'PUBLIC', 'is_active' => true]));
    $this->actingAs($this->head)->get(route('agendas.show', $agenda))->assertOk()->assertSee($letter->submission->tracking_code)->assertViewHas('sourceLink', fn ($link) => $link !== null);
    $other = User::factory()->create()->assignRole('kepala_lpka');
    r5Assign($letter, $this->admin, $other);
    $this->get(route('agendas.show', $agenda))->assertOk()->assertDontSee($letter->submission->tracking_code)->assertViewHas('sourceLink', null);
    $this->get(route('correspondence.show', $letter))->assertForbidden();
});

test('linked agenda rejects source PDF and privileged publication fields', function (string $field) {
    [$letter] = r5Letter();
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'verify');
    $value = $field === 'file' ? r5Pdf() : '1';
    $this->actingAs($this->admin)->postJson(route('correspondence.agenda.store', $letter), r5AgendaData([$field => $value]))->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(Agenda::count())->toBe(0)->and(Storage::disk('agenda_attachments')->allFiles())->toBe([]);
})->with(['file', 'source_submission_id', 'attachment_is_public']);

test('inactive or mixed administrator cannot gain inbox permissions from generic capability grants', function (string $condition) {
    [$letter] = r5Letter();
    if ($condition === 'inactive') {
        $this->admin->update(['is_active' => false]);
    }
    if ($condition === 'student') {
        $this->admin->assignRole('mahasiswa');
    }
    if ($condition === 'head') {
        $this->admin->update(['division_id' => Division::factory()->create()->id]);
        $this->admin->assignRole('kepala_bagian');
    }
    if ($condition === 'permission') {
        $this->admin->roles->first()->revokePermissionTo('verify-submission');
    }
    if ($condition === 'unverified') {
        $this->admin->forceFill(['email_verified_at' => null])->save();
    }
    $actor = $this->admin->fresh();
    expect(Gate::forUser($actor)->allows('manage', $letter->fresh()))->toBeFalse()->and(Gate::forUser($actor)->allows('view', $letter->fresh()))->toBeFalse();
})->with(['inactive', 'student', 'head', 'permission', 'unverified']);

test('invalid internal category dates and negative pagination fail validation', function (array $filters, string $field) {
    $this->actingAs($this->admin)->getJson(route('correspondence.index', $filters + ['tab' => 'incoming']))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([[['category' => 'UNKNOWN'], 'category'], [['status' => 'CUSTOM'], 'status'], [['from' => '2026-02-29'], 'from'], [['from' => '2026-10-08', 'to' => '2026-10-07'], 'to'], [['page' => 0], 'page']]);

test('audit metadata is non identifying and preserved immutable history includes every human action', function () {
    [$letter] = r5Letter();
    app(UpdateLetterAction::class)->execute($letter, $this->admin, 'classify', ['category' => 'UNDANGAN']);
    r5Finish($letter, $this->admin, $this->head);
    expect($letter->submission->histories()->pluck('action')->all())->toContain('CREATED', 'FILE_UPLOADED', 'LETTER_RECEIVED', 'LETTER_CLASSIFIED', 'LETTER_VERIFIED', 'LETTER_DISPOSITIONED', 'LETTER_PROCESSING', 'LETTER_HANDLED', 'COMPLETED');
    $events = AuditLog::where('event', 'like', 'LETTER_%')->get();
    foreach ($events as $event) {
        expect($event->metadata)->toBe([]);
    }
    expect($events->pluck('event')->all())->toContain('LETTER_RECEIVED', 'LETTER_CLASSIFIED', 'LETTER_VERIFIED', 'LETTER_DISPOSITIONED', 'LETTER_PROCESSING', 'LETTER_HANDLED', 'LETTER_COMPLETED');
    $this->actingAs($this->admin)->get(route('audit.index', ['event' => 'LETTER_DISPOSITIONED']))->assertOk()->assertDontSee('Disposisi privat');
});

test('private original PDF is absent from public downloads assets and storage URLs', function () {
    [$letter] = r5Letter();
    $file = $letter->submission->files->sole();
    $this->get(route('public.downloads'))->assertOk()->assertDontSee($letter->submission->title)->assertDontSee($file->original_name);
    $this->get(route('submissions.files.download', $file))->assertRedirect(route('login'));
    $this->get('/storage/'.$file->file_path)->assertStatus(403);
});

test('public service directs every account to single correspondence form and AI catalog uses only master facts', function () {
    $this->get(route('public.service', $this->service->slug))->assertOk()->assertSee(route('public.letter-create'))->assertDontSee('Ajukan sebagai tamu');
    $this->actingAs(User::factory()->create()->assignRole('mahasiswa'))->get(route('public.service', $this->service->slug))->assertOk()->assertSee('Kirim Surat')->assertDontSee('Ajukan Sekarang');
    [$letter] = r5Letter();
    $document = app(KnowledgeCatalog::class)->resolve('service', $this->service->id);
    expect($document->content)->toContain('Kirim Surat')->not->toContain('Perihal privat');
    expect(app(KnowledgeCatalog::class)->resolve('letter', $letter->id))->toBeNull();
});

test('correspondence list avoids per record relationship queries', function () {
    for ($i = 0; $i < 21; $i++) {
        [$letter] = r5Letter(['subject' => 'Bounded '.$i]);
        r5Assign($letter, $this->admin, $this->head);
    }
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        if (str_contains($query->sql, 'letter_dispositions') || str_contains($query->sql, 'letter_details')) {
            $queries[] = $query->sql;
        }
    });
    $this->actingAs($this->head->fresh())->get(route('correspondence.index', ['tab' => 'incoming']))->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->total() === 21 && $rows->count() === 20);
    expect(count($queries))->toBeLessThanOrEqual(5);
});

test('intake failures return safe errors and do not log sender content or exception payloads', function () {
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Sensitive database bindings surat@example.test'));
    Log::spy();
    $this->from(route('public.letter-create'))->post(route('public.letter-store'), r5Payload(['file' => r5Pdf()]))->assertRedirect(route('public.letter-create'))->assertSessionHasErrors(['file' => 'Surat belum berhasil dikirim. Silakan coba kembali atau hubungi LPKA.']);
    Log::shouldHaveReceived('warning')->once()->with('LETTER_INTAKE_FAILED', ['exception_type' => 'RuntimeException']);
    expect(Submission::count())->toBe(0)->and(Storage::disk('submissions')->allFiles())->toBe([]);
});

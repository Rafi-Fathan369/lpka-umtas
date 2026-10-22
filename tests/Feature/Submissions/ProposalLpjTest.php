<?php

use App\Actions\Services\ConfigureProposalLpjAction;
use App\Actions\Submissions\ApproveSubmissionStepAction;
use App\Actions\Submissions\ConfirmProposalActivityAction;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\UploadProposalLpjAction;
use App\Actions\Submissions\VerifySubmissionAction;
use App\Models\AdministrativeDocumentEntry;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\ProposalFollowUp;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00', 'Asia/Jakarta'));
    Storage::fake('submissions');
    $this->student = User::factory()->create()->assignRole('mahasiswa');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
    $this->service = ServiceType::factory()->create(['name' => 'Proposal Kegiatan']);
    $this->divisionHead = User::factory()->create(['division_id' => $this->service->division_id])->assignRole('kepala_bagian');
    $this->requirement = ServiceRequirement::factory()->create(['service_type_id' => $this->service->id, 'allowed_extensions' => ['pdf'], 'is_required' => true]);
    foreach (['super_admin', 'kepala_bagian', 'kepala_lpka'] as $index => $role) {
        ServiceWorkflowStep::factory()->create(['service_type_id' => $this->service->id, 'role_key' => $role, 'step_order' => $index + 1]);
    }
    $this->lpjService = app(ConfigureProposalLpjAction::class)->execute($this->service, $this->admin);
    $this->service->refresh();
    $this->proposal = app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Kegiatan ilmiah'], [$this->requirement->id => h7Pdf('proposal.pdf')], $this->student, true);
});

function h7Pdf(string $name = 'lpj.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF");
}

function h7Approve(Submission $root, object $context): Submission
{
    app(VerifySubmissionAction::class)->execute($root, $context->admin);
    app(ApproveSubmissionStepAction::class)->execute($root->fresh(), $context->divisionHead);
    app(ApproveSubmissionStepAction::class)->execute($root->fresh(), $context->head);

    return $root->fresh();
}

function h7Verified(object $context, string $date = '2026-10-12'): ProposalFollowUp
{
    $root = h7Approve($context->proposal, $context);
    app(ConfirmProposalActivityAction::class)->execute($root, $context->student, 'confirm', ['actual_end_date' => $date]);

    return app(ConfirmProposalActivityAction::class)->execute($root, $context->admin, 'verify', ['actual_end_date' => $date]);
}

test('proposal final decision remains approved and both archives and revision histories stay linked', function () {
    $followUp = h7Verified($this);
    expect($this->proposal->fresh()->status)->toBe('APPROVED')->and($this->proposal->approvals()->count())->toBe(3)
        ->and($followUp->due_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'))->toBe('2026-10-19 23:59:59');
    $this->actingAs($this->student)->post(route('submissions.lpj.store', $this->proposal), ['file' => h7Pdf()])->assertSessionHasNoErrors()->assertRedirect(route('submissions.show', $this->proposal));
    $lpj = $followUp->fresh()->lpj;
    expect($lpj->status)->toBe('SUBMITTED')->and($followUp->fresh()->isLate())->toBeTrue();
    $this->actingAs($this->admin)->post(route('workflow.decide', $lpj), ['decision' => 'revision_requested', 'notes' => 'Lengkapi ringkasan kegiatan.', 'revision_requirements' => [$lpj->serviceType->requirements()->sole()->id]])->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('Kirim versi revisi LPJ')->assertSee('Lengkapi ringkasan kegiatan.');
    $this->post(route('submissions.files.store', $lpj), ['service_requirement_id' => $lpj->serviceType->requirements()->sole()->id, 'file' => h7Pdf('perbaikan.pdf')])->assertSessionHasNoErrors();
    $lpj = h7Approve($lpj, $this);
    expect($lpj->status)->toBe('COMPLETED')->and($lpj->files()->count())->toBe(2)->and($lpj->approvals()->count())->toBe(4)
        ->and(AdministrativeDocumentEntry::where('submission_id', $this->proposal->id)->sole()->kind->value)->toBe('PROPOSAL')
        ->and(AdministrativeDocumentEntry::where('submission_id', $lpj->id)->sole()->kind->value)->toBe('LPJ')
        ->and($this->proposal->histories()->where('action', 'LINKED_LPJ_ACCEPTED')->exists())->toBeTrue();
    foreach ($lpj->files as $file) {
        expect(Storage::disk('submissions')->exists($file->file_path))->toBeTrue();
    }
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('LPJ diterima.')->assertSee('Dikirim terlambat');
    $this->actingAs($this->admin)->get(route('administrative-archive.index'))->assertOk()->assertSee('Proposal Kegiatan')->assertSee('LPJ / Laporan Kegiatan');
});

test('calendar deadline is based on actual end date in WIB across month year and leap boundaries', function (string $actual, string $expected) {
    $this->travelTo(CarbonImmutable::parse('2028-04-10 00:10', 'Asia/Jakarta'));
    $followUp = h7Verified($this, $actual);
    expect($followUp->due_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'))->toBe($expected.' 23:59:59')
        ->and($followUp->due_at->format('H:i:s'))->toBe('16:59:59');
})->with([['2026-10-29', '2026-11-05'], ['2026-12-29', '2027-01-05'], ['2028-02-25', '2028-03-03']]);

test('deadline boundary accepts the final second and flags the following second', function (string $instant, bool $late) {
    h7Verified($this);
    $this->travelTo(CarbonImmutable::parse($instant, 'Asia/Jakarta'));
    $lpj = app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf());
    expect($this->proposal->proposalFollowUp()->sole()->isLate())->toBe($late);
    $this->travelTo(now()->addMonth());
    expect($this->proposal->proposalFollowUp()->sole()->isLate())->toBe($late)->and($lpj->status)->toBe('SUBMITTED');
})->with([['2026-10-19 23:59:59', false], ['2026-10-19 23:59:59.999999', false], ['2026-10-20 00:00:00', true]]);

test('admin requests date correction without overwriting approvals and verifies a fresh date', function () {
    h7Verified($this);
    $approvals = $this->proposal->approvals()->get()->toArray();
    $this->actingAs($this->admin)->post(route('submissions.activity', $this->proposal), ['operation' => 'correct', 'actual_end_date' => '2026-10-12', 'reason' => 'Sesuaikan tanggal akhir pada jadwal.'])->assertSessionHasNoErrors();
    $followUp = $this->proposal->proposalFollowUp()->sole();
    expect($followUp->due_at)->toBeNull()->and($followUp->confirmation_status)->toBe('CORRECTION');
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('Sesuaikan tanggal akhir pada jadwal.');
    $this->post(route('submissions.activity', $this->proposal), ['operation' => 'confirm', 'actual_end_date' => '2026-10-18'])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('submissions.activity', $this->proposal), ['operation' => 'verify', 'actual_end_date' => '2026-10-12'])->assertStatus(409);
    $this->post(route('submissions.activity', $this->proposal), ['operation' => 'verify', 'actual_end_date' => '2026-10-18'])->assertSessionHasNoErrors();
    expect($followUp->fresh()->due_at->setTimezone('Asia/Jakarta')->format('Y-m-d'))->toBe('2026-10-25')->and($this->proposal->approvals()->get()->toArray())->toBe($approvals);
});

test('date confirmation rejects future invalid and injected deadline values', function (array $data) {
    h7Approve($this->proposal, $this);
    $this->actingAs($this->student)->post(route('submissions.activity', $this->proposal), ['operation' => 'confirm'] + $data)->assertSessionHasErrors();
    expect($this->proposal->proposalFollowUp()->sole()->confirmation_status)->toBe('WAITING');
})->with([[['actual_end_date' => '2026-10-21']], [['actual_end_date' => '2026-02-30']], [['actual_end_date' => '2026-10-18', 'due_at' => '2099-12-31']]]);

test('confirmation cannot happen before final approval and upload cannot precede verification', function () {
    $this->actingAs($this->student)->post(route('submissions.activity', $this->proposal), ['operation' => 'confirm', 'actual_end_date' => '2026-10-18'])->assertForbidden();
    h7Approve($this->proposal, $this);
    $this->post(route('submissions.lpj.store', $this->proposal), ['file' => h7Pdf()])->assertForbidden();
    $this->post(route('submissions.activity', $this->proposal), ['operation' => 'confirm', 'actual_end_date' => '2026-10-18'])->assertSessionHasNoErrors();
    $this->post(route('submissions.lpj.store', $this->proposal), ['file' => h7Pdf()])->assertForbidden();
    $this->post(route('submissions.activity', $this->proposal), ['operation' => 'verify', 'actual_end_date' => '2026-10-18'])->assertForbidden();
});

test('outsiders cannot confirm verify upload monitor or download private files', function (string $role) {
    h7Verified($this);
    $outsider = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole($role);
    $this->actingAs($outsider)->post(route('submissions.activity', $this->proposal), ['operation' => 'confirm', 'actual_end_date' => '2026-10-18'])->assertForbidden();
    $this->post(route('submissions.activity', $this->proposal), ['operation' => 'correct', 'actual_end_date' => '2026-10-12', 'reason' => 'Bukan lingkup'])->assertForbidden();
    $this->post(route('submissions.lpj.store', $this->proposal), ['file' => h7Pdf()])->assertForbidden();
    $download = $this->get(route('submissions.files.download', $this->proposal->files()->sole()));
    if ($role === 'kepala_lpka') {
        $download->assertOk();
    } else {
        $download->assertForbidden();
    }
    if ($role === 'mahasiswa') {
        $this->get(route('submissions.proposals'))->assertOk()->assertDontSee('Kegiatan ilmiah');
    } else {
        $this->get(route('submissions.proposals'))->assertForbidden();
    }
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guest inactive revoked and mixed role actors cannot bypass lifecycle permissions', function () {
    h7Verified($this);
    $this->get(route('submissions.proposals'))->assertRedirect(route('login'));
    $this->post(route('submissions.lpj.store', $this->proposal), ['file' => h7Pdf()])->assertRedirect(route('login'));
    $this->admin->forceFill(['email_verified_at' => null])->save();
    expect(fn () => app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->admin, 'correct', ['actual_end_date' => '2026-10-12', 'reason' => 'Belum terverifikasi']))->toThrow(AuthorizationException::class);
    $this->admin->forceFill(['email_verified_at' => now()])->save();
    $this->admin->assignRole('mahasiswa');
    expect(fn () => app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->admin, 'correct', ['actual_end_date' => '2026-10-12', 'reason' => 'Tidak boleh']))->toThrow(AuthorizationException::class);
    $this->student->forceFill(['email_verified_at' => null])->save();
    expect(fn () => app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf()))->toThrow(AuthorizationException::class);
    $this->student->forceFill(['email_verified_at' => now(), 'is_active' => false])->save();
    expect(fn () => app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf()))->toThrow(AuthorizationException::class);
});

test('one proposal has exactly one LPJ even after repeated requests and date becomes fixed', function () {
    h7Verified($this);
    $lpj = app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf());
    $this->actingAs($this->student)->post(route('submissions.lpj.store', $this->proposal), ['file' => h7Pdf()])->assertForbidden();
    $this->actingAs($this->admin)->post(route('submissions.activity', $this->proposal), ['operation' => 'correct', 'actual_end_date' => '2026-10-12', 'reason' => 'Ubah setelah LPJ'])->assertForbidden();
    expect(Submission::where('service_type_id', $this->lpjService->id)->count())->toBe(1)->and($this->proposal->proposalFollowUp()->sole()->lpj_submission_id)->toBe($lpj->id);
    expect(fn () => DB::transaction(fn () => ProposalFollowUp::forceCreate(['proposal_id' => $this->proposal->id, 'lpj_service_type_id' => $this->lpjService->id, 'deadline_days' => 7])))->toThrow(QueryException::class);
});

test('linked LPJ cannot be submitted through an unrelated standalone intake', function () {
    $this->actingAs($this->student)->post(route('submissions.store'), ['service_type_id' => $this->lpjService->id, 'title' => 'Bypass', 'activity_date' => '2026-10-18', 'intent' => 'submit', 'files' => [$this->lpjService->requirements()->sole()->id => h7Pdf()]])->assertSessionHasErrors('service_type_id');
    expect(Submission::where('service_type_id', $this->lpjService->id)->exists())->toBeFalse();
});

test('linked LPJ enforces PDF content extension and size', function (string $kind) {
    h7Verified($this);
    $file = match ($kind) {
        'extension' => h7Pdf('lpj.php'), 'content' => UploadedFile::fake()->createWithContent('lpj.pdf', '<?php echo 1;'), 'size' => UploadedFile::fake()->create('lpj.pdf', 20481, 'application/pdf'),
    };
    $this->actingAs($this->student)->post(route('submissions.lpj.store', $this->proposal), ['file' => $file])->assertSessionHasErrors();
    expect($this->proposal->proposalFollowUp()->sole()->lpj_submission_id)->toBeNull();
})->with(['extension', 'content', 'size']);

test('configuration changes affect new proposals only and historical service behavior is preserved', function () {
    $snapshot = $this->proposal->proposalFollowUp()->sole();
    app(ConfigureProposalLpjAction::class)->execute($this->service, $this->admin, 10);
    $next = app(CreateSubmissionAction::class)->execute($this->service->fresh(), ['title' => 'Kegiatan berikutnya'], [$this->requirement->id => h7Pdf()], $this->student, true);
    expect($snapshot->fresh()->deadline_days)->toBe(7)->and($next->proposalFollowUp->deadline_days)->toBe(10);
    $this->service->update(['proposal_lpj_enabled' => false]);
    $historical = app(CreateSubmissionAction::class)->execute($this->service->fresh(), ['title' => 'Tanpa kebijakan'], [$this->requirement->id => h7Pdf()], $this->student, true);
    app(ConfigureProposalLpjAction::class)->execute($this->service->fresh(), $this->admin);
    $historical = h7Approve($historical, $this);
    expect($historical->status)->toBe('COMPLETED')->and($historical->proposalFollowUp)->toBeNull();
});

test('setup is idempotent keeps institutional workflow and requires administrative authority', function () {
    $before = $this->lpjService->workflowSteps()->pluck('role_key')->all();
    $lpj = app(ConfigureProposalLpjAction::class)->execute($this->service, $this->admin);
    expect($lpj->id)->toBe($this->lpjService->id)->and($before)->toBe(['super_admin', 'kepala_bagian', 'kepala_lpka'])
        ->and(ServiceType::where('form_profile', 'LPJ')->count())->toBe(1);
    expect(fn () => app(ConfigureProposalLpjAction::class)->execute($this->service, $this->student))->toThrow(AuthorizationException::class);
    expect(fn () => app(ConfigureProposalLpjAction::class)->execute($this->service, $this->admin, 0))->toThrow(ValidationException::class);
});

test('audit failure rolls back the LPJ link submission notifications and new bytes', function () {
    h7Verified($this);
    $files = Storage::disk('submissions')->allFiles();
    $count = DB::table('notifications')->count();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->withArgs(fn ($event) => $event === 'PROPOSAL_LPJ_LINKED')->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf()))->toThrow(RuntimeException::class);
    expect($this->proposal->proposalFollowUp()->sole()->lpj_submission_id)->toBeNull()->and(Storage::disk('submissions')->allFiles())->toBe($files)
        ->and(Submission::where('service_type_id', $this->lpjService->id)->count())->toBe(0)->and(DB::table('notifications')->count())->toBe($count);
});

test('monitor filters and dashboard use actual authorized states and keep internal notes private', function () {
    h7Verified($this);
    $this->proposal->comments()->create(['user_id' => $this->admin->id, 'visibility' => 'INTERNAL', 'body' => 'SECRET_INTERNAL_H7']);
    $this->actingAs($this->admin)->get(route('submissions.proposals', ['stage' => 'late']))->assertOk()->assertSee('Kegiatan ilmiah')->assertSee('Terlambat');
    $this->get(route('submissions.proposals', ['stage' => 'complete']))->assertOk()->assertDontSee('Kegiatan ilmiah');
    $this->get(route('dashboard'))->assertOk()->assertSee('Proposal & LPJ kegiatan', false)->assertSee(route('submissions.proposals'), false);
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('Unggah LPJ kegiatan')->assertDontSee('SECRET_INTERNAL_H7')->assertSee('23.59 WIB');
    $this->get(route('submissions.proposals', ['stage' => 'foreign']))->assertSessionHasErrors('stage');
    expect(AuditLog::where('event', 'ACTIVITY_COMPLETION_VERIFIED')->sole()->metadata)->toBe([]);
});

test('configured durations calculate a new deadline while historical policy snapshots remain unchanged', function () {
    app(ConfigureProposalLpjAction::class)->execute($this->service, $this->admin, 10);
    $old = $this->proposal;
    $this->proposal = app(CreateSubmissionAction::class)->execute($this->service->fresh(), ['title' => 'Durasi baru'], [$this->requirement->id => h7Pdf()], $this->student, true);
    $followUp = h7Verified($this, '2026-10-18');
    expect($followUp->due_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'))->toBe('2026-10-28 23:59:59')->and($old->proposalFollowUp->deadline_days)->toBe(7);
});

test('pending date requires a correction reason and a verification cannot be replayed', function () {
    h7Verified($this);
    $this->actingAs($this->admin)->post(route('submissions.activity', $this->proposal), ['operation' => 'correct', 'actual_end_date' => '2026-10-12'])->assertSessionHasErrors('reason');
    $this->post(route('submissions.activity', $this->proposal), ['operation' => 'verify', 'actual_end_date' => '2026-10-12'])->assertStatus(409);
    expect($this->proposal->proposalFollowUp()->sole()->confirmation_status)->toBe('VERIFIED');
});

test('verification audit failure rolls back deadline verification history and notifications', function () {
    h7Approve($this->proposal, $this);
    app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->student, 'confirm', ['actual_end_date' => '2026-10-18']);
    $histories = $this->proposal->histories()->count();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->admin, 'verify', ['actual_end_date' => '2026-10-18']))->toThrow(RuntimeException::class);
    $followUp = $this->proposal->proposalFollowUp()->sole();
    expect($followUp->confirmation_status)->toBe('PENDING')->and($followUp->due_at)->toBeNull()->and($this->proposal->histories()->count())->toBe($histories);
});

test('a linked LPJ cannot be reused by a second proposal and ordinary relationship edits are blocked', function () {
    h7Verified($this);
    $lpj = app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf());
    $other = Submission::factory()->create(['service_type_id' => $this->service->id, 'user_id' => $this->student->id]);
    expect(fn () => DB::transaction(fn () => ProposalFollowUp::forceCreate(['proposal_id' => $other->id, 'lpj_service_type_id' => $this->lpjService->id, 'deadline_days' => 7, 'lpj_submission_id' => $lpj->id])))->toThrow(QueryException::class);
    $link = $this->proposal->proposalFollowUp()->sole();
    expect(fn () => $link->forceFill(['deadline_days' => 365])->save())->toThrow(LogicException::class);
    expect(fn () => $link->delete())->toThrow(LogicException::class);
});

test('revoked verification capability and inactive owning division fail closed', function () {
    h7Verified($this);
    $this->admin->syncRoles([]);
    $this->admin->givePermissionTo('view-submission', 'verify-submission');
    expect(fn () => app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->admin, 'correct', ['actual_end_date' => '2026-10-12', 'reason' => 'Tanpa role']))->toThrow(AuthorizationException::class);
    Division::findOrFail($this->service->division_id)->update(['is_active' => false]);
    expect(fn () => app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf()))->toThrow(ValidationException::class);
});

test('due soon missing confirmation review and completion filters remain consistent', function () {
    h7Approve($this->proposal, $this);
    $this->actingAs($this->admin)->get(route('submissions.proposals', ['stage' => 'confirmation']))->assertOk()->assertSee('Kegiatan ilmiah');
    app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->student, 'confirm', ['actual_end_date' => '2026-10-14']);
    $this->get(route('submissions.proposals', ['stage' => 'verification']))->assertOk()->assertSee('Kegiatan ilmiah');
    app(ConfirmProposalActivityAction::class)->execute($this->proposal, $this->admin, 'verify', ['actual_end_date' => '2026-10-14']);
    $this->get(route('submissions.proposals', ['stage' => 'due_soon']))->assertOk()->assertSee('Kegiatan ilmiah');
    $lpj = app(UploadProposalLpjAction::class)->execute($this->proposal, $this->student, h7Pdf());
    $this->get(route('submissions.proposals', ['stage' => 'review']))->assertOk()->assertSee('Kegiatan ilmiah');
    $this->get(route('submissions.proposals', ['stage' => 'upload']))->assertOk()->assertDontSee('Kegiatan ilmiah');
    h7Approve($lpj, $this);
    $this->get(route('submissions.proposals', ['stage' => 'complete']))->assertOk()->assertSee('Kegiatan ilmiah');
});

test('unapproved proposal states have accurate labels and never expose activity or LPJ mutations', function (string $state, string $label, string $stage) {
    $root = $this->proposal;
    if ($state === 'DRAFT') {
        $root = app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Kegiatan draf'], [], $this->student, false);
    } else {
        $payload = ['decision' => $state === 'REJECTED' ? 'rejected' : 'revision_requested', 'notes' => 'Periksa ketentuan kegiatan.'];
        if ($state === 'REVISION_REQUIRED') {
            $payload['revision_requirements'] = [$this->requirement->id];
        }
        $this->actingAs($this->admin)->post(route('workflow.decide', $root), $payload)->assertSessionHasNoErrors();
    }
    expect($root->fresh()->proposalFollowUp->stage())->toBe($stage);
    $this->actingAs($this->student)->get(route('submissions.show', $root))->assertOk()->assertSee($label)->assertDontSee('Konfirmasi Kegiatan Selesai')->assertDontSee('Unggah LPJ kegiatan');
    $this->post(route('submissions.activity', $root), ['operation' => 'confirm', 'actual_end_date' => '2026-10-18'])->assertForbidden();
    $this->post(route('submissions.lpj.store', $root), ['file' => h7Pdf()])->assertForbidden();
})->with([['DRAFT', 'Draf proposal', 'proposal_draft'], ['REVISION_REQUIRED', 'Proposal perlu revisi', 'proposal_revision'], ['REJECTED', 'Proposal ditolak', 'proposal_rejected']]);

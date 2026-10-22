<?php

use App\Actions\Services\ConfigureProposalLpjAction;
use App\Actions\Submissions\ApproveSubmissionStepAction;
use App\Actions\Submissions\ConfirmProposalActivityAction;
use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SavePdfReviewAction;
use App\Actions\Submissions\SavePdfReviewDraftAction;
use App\Actions\Submissions\UploadProposalLpjAction;
use App\Actions\Submissions\VerifySubmissionAction;
use App\Models\Division;
use App\Models\Ormawa;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionAdminFollowUp;
use App\Models\SubmissionContactSetting;
use App\Models\SubmissionFile;
use App\Models\SubmissionPdfAnnotation;
use App\Models\SubmissionReview;
use App\Models\SubmissionReviewDraft;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\ProposalApplicant;
use App\Services\Submissions\SubmissionAccessQuery;
use App\Services\Submissions\SubmissionWhatsApp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('submissions');
    $this->student = User::factory()->create(['phone' => '081234567890', 'nim' => '2026123456', 'study_program' => 'Informatika'])->assignRole('mahasiswa');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
    $this->service = ServiceType::factory()->create(['code' => 'PROP', 'name' => 'Proposal Kegiatan']);
    $this->divisionHead = User::factory()->create(['division_id' => $this->service->division_id])->assignRole('kepala_bagian');
    $this->requirement = ServiceRequirement::factory()->create(['service_type_id' => $this->service->id, 'allowed_extensions' => ['pdf'], 'is_required' => true]);
    foreach (['super_admin', 'kepala_bagian', 'kepala_lpka'] as $i => $role) {
        ServiceWorkflowStep::factory()->create(['service_type_id' => $this->service->id, 'step_order' => $i + 1, 'role_key' => $role]);
    }
    app(ConfigureProposalLpjAction::class)->execute($this->service, $this->admin);
    $this->service->refresh()->forceFill(['proposal_v5_enabled' => true, 'proposal_direct_allowed' => true, 'proposal_division_allowed' => true])->save();
    $this->proposal = app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Forum mahasiswa V5', 'activity_date' => '2026-10-15', 'planned_end_date' => '2026-10-16', 'activity_location' => 'Aula UMTAS', 'proposer_category' => 'INDIVIDUAL'], [$this->requirement->id => v5Pdf()], $this->student, true);
    $this->file = $this->proposal->files()->sole();
});

function v5Pdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('proposal.pdf', "%PDF-1.4\n1 0 obj <</Type /Catalog /Pages 2 0 R>> endobj\n2 0 obj <</Type /Pages /Count 1 /Kids [3 0 R]>> endobj\n3 0 obj <</Type /Page /Parent 2 0 R /MediaBox [0 0 595 842]>> endobj\ntrailer <</Root 1 0 R>>\n%%EOF");
}

function v5Review(object $context, string $operation = 'note', array $extra = []): array
{
    return $extra + ['request_key' => (string) Str::uuid(), 'expected_sha256' => hash('sha256', Storage::disk('submissions')->get($context->file->file_path)), 'expected_epoch' => $context->proposal->fresh()->getAttribute('review_epoch'),
        'operation' => $operation, 'visibility' => 'APPLICANT', 'applicant_message' => 'Periksa kembali anggaran.', 'admin_instruction' => 'INSTRUKSI_RAHASIA_ADMIN',
        'revision_requirements' => [$context->requirement->id], 'annotations' => [
            ['page' => 1, 'tool' => 'highlight', 'x' => .1, 'y' => .2, 'w' => .3, 'h' => .04],
            ['page' => 1, 'tool' => 'red', 'x' => .1, 'y' => .4, 'w' => .3, 'h' => .04],
            ['page' => 1, 'tool' => 'pen', 'x' => .2, 'y' => .3, 'w' => 0, 'h' => 0, 'points' => [['x' => .2, 'y' => .3], ['x' => .3, 'y' => .4]]],
            ['page' => 1, 'tool' => 'comment', 'x' => .2, 'y' => .3, 'w' => 0, 'h' => 0, 'comment' => 'Perbaiki nominal di sini.'],
        ]];
}

function v5Forward(object $context, string $route = 'head'): void
{
    app(VerifySubmissionAction::class)->execute($context->proposal, $context->admin, 'Administrasi diperiksa', $route);
    if ($route === 'division') {
        app(ApproveSubmissionStepAction::class)->execute($context->proposal->fresh(), $context->divisionHead);
    }
}

test('new proposal accepts activity identity and exposes success WhatsApp without requiring a message', function () {
    expect($this->proposal->status)->toBe('SUBMITTED')->and($this->proposal->getAttribute('proposal_v5'))->toBeTrue()->and($this->proposal->currentWorkflowStep->role_key)->toBe('super_admin');
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('data-v5-tab="documents"', false)->assertSee('Nomor WhatsApp Admin belum tersedia');
    expect($this->admin->notifications()->count())->toBe(1);
});

test('admin chooses an allowed proposal route and division isolation cannot be bypassed', function (string $route) {
    $this->actingAs($this->admin)->post(route('workflow.verify', $this->proposal), ['proposal_route' => $route])->assertSessionHasNoErrors();
    $root = $this->proposal->fresh();
    expect($root->getAttribute('proposal_route'))->toBe($route)->and($root->currentWorkflowStep->role_key)->toBe($route === 'head' ? 'kepala_lpka' : 'kepala_bagian');
    $foreign = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    $this->actingAs($foreign)->post(route('workflow.decide', $root), ['decision' => 'approved'])->assertForbidden();
    if ($route === 'division') {
        $this->actingAs($this->divisionHead)->post(route('workflow.decide', $root), ['decision' => 'approved'])->assertSessionHasNoErrors();
    }
    expect($this->proposal->fresh()->currentWorkflowStep->role_key)->toBe('kepala_lpka');
    expect($this->proposal->histories()->where('action', 'PROPOSAL_ROUTED')->sole()->user_id)->toBe($this->admin->id);
})->with(['head', 'division']);

test('missing or disallowed routes roll back and legacy service decisions cannot skip required steps', function () {
    $this->actingAs($this->admin)->post(route('workflow.verify', $this->proposal), [])->assertSessionHasErrors('proposal_route');
    expect($this->proposal->approvals()->count())->toBe(0);
    $this->proposal->forceFill(['proposal_direct_allowed' => false])->save();
    $this->post(route('workflow.verify', $this->proposal), ['proposal_route' => 'head'])->assertSessionHasErrors('proposal_route');
    $legacy = Submission::factory()->create(['service_type_id' => $this->service->id, 'division_id' => $this->service->division_id, 'status' => 'IN_REVIEW', 'current_workflow_step_id' => $this->service->workflowSteps()->where('role_key', 'kepala_bagian')->sole()->id]);
    $this->actingAs($this->head)->post(route('workflow.decide', $legacy), ['decision' => 'approved'])->assertForbidden();
});

test('PDF source viewer and review enforce ownership division capability and current head step', function (string $who) {
    v5Forward($this);
    $actor = match ($who) {
        'guest' => null, 'other_student' => User::factory()->create()->assignRole('mahasiswa'), 'foreign_division' => User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian'), 'admin' => $this->admin, 'student' => $this->student, default => $this->head
    };
    if ($actor) {
        $this->actingAs($actor);
    }
    $view = $this->get(route('submissions.reviews.show', [$this->proposal, $this->file]));
    if ($who === 'guest') {
        $view->assertRedirect();
    } elseif (in_array($who, ['other_student', 'foreign_division'], true)) {
        $view->assertForbidden();
    } else {
        $view->assertOk();
    }
    $write = $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this));
    if ($who === 'head') {
        $write->assertSessionHasNoErrors()->assertRedirect();
    } elseif ($who === 'guest') {
        $write->assertRedirect();
    } else {
        $write->assertForbidden();
    }
})->with(['guest', 'other_student', 'foreign_division', 'admin', 'student', 'head']);

test('published annotations remain positional per version while instructions stay internal and retries do not duplicate', function () {
    v5Forward($this);
    $beforeBytes = Storage::disk('submissions')->get($this->file->file_path);
    $data = v5Review($this, 'revision_requested');
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $data)->assertSessionHasNoErrors();
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $data)->assertSessionHasNoErrors();
    expect(SubmissionReview::count())->toBe(1)->and(SubmissionPdfAnnotation::count())->toBe(4)->and(SubmissionAdminFollowUp::count())->toBe(1)
        ->and($this->proposal->fresh()->status)->toBe('REVISION_REQUIRED')->and(Storage::disk('submissions')->get($this->file->file_path))->toBe($beforeBytes);
    $review = SubmissionReview::sole();
    expect(fn () => $review->update(['visibility' => 'INTERNAL']))->toThrow(LogicException::class);
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('Periksa kembali anggaran.')->assertDontSee('INSTRUKSI_RAHASIA_ADMIN');
    $this->get(route('submissions.reviews.show', [$this->proposal, $this->file]))->assertOk()->assertSee('Perbaiki nominal di sini.')->assertDontSee('INSTRUKSI_RAHASIA_ADMIN');
    $this->post(route('submissions.files.store', $this->proposal), ['service_requirement_id' => $this->requirement->id, 'file' => v5Pdf()])->assertSessionHasNoErrors();
    $new = $this->proposal->files()->where('is_current', true)->sole();
    expect($new->version)->toBe(2)->and($this->proposal->fresh()->status)->toBe('REVISED')->and($this->proposal->fresh()->currentWorkflowStep->role_key)->toBe('kepala_lpka');
    $this->get(route('submissions.reviews.show', [$this->proposal, $new]))->assertOk()->assertDontSee('Perbaiki nominal di sini.');
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this))->assertStatus(409);
    $this->actingAs($this->admin)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('INSTRUKSI_RAHASIA_ADMIN');
});

test('head ACC creates one independent admin task and H plus seven starts at verified actual end date', function () {
    $this->travelTo(now()->setTimezone('Asia/Jakarta')->setDate(2026, 10, 21));
    v5Forward($this);
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, 'approved'))->assertSessionHasNoErrors();
    $root = $this->proposal->fresh();
    expect($root->status)->toBe('APPROVED')->and(SubmissionAdminFollowUp::sole()->status)->toBe('PENDING');
    $task = SubmissionAdminFollowUp::sole();
    $payload = ['status' => 'DONE', 'notes' => 'Dicetak dan ditangani secara fisik.', 'expected_revision' => 0];
    $this->actingAs($this->admin)->put(route('submission-follow-ups.update', $task), $payload)->assertSessionHasNoErrors();
    $this->put(route('submission-follow-ups.update', $task), $payload)->assertSessionHasNoErrors();
    expect($root->fresh()->status)->toBe('APPROVED')->and($root->histories()->where('action', 'ADMIN_FOLLOW_UP_UPDATED')->count())->toBe(1);
    app(ConfirmProposalActivityAction::class)->execute($root, $this->student, 'confirm', ['actual_end_date' => '2026-10-12']);
    app(ConfirmProposalActivityAction::class)->execute($root, $this->admin, 'verify', ['actual_end_date' => '2026-10-12']);
    expect($root->proposalFollowUp()->sole()->due_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'))->toBe('2026-10-19 23:59:59');
    $lpj = app(UploadProposalLpjAction::class)->execute($root, $this->student, v5Pdf());
    expect($root->proposalFollowUp()->sole()->lpj_submission_id)->toBe($lpj->id)->and($root->proposalFollowUp()->sole()->isLate())->toBeTrue();
});

test('meeting hardcopy and return to admin hold review without inventing an approval then resume at head', function (string $kind) {
    v5Forward($this);
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, $kind, ['meeting_at' => '2026-10-22T09:30', 'meeting_place' => 'Ruang LPKA', 'hardcopy_document' => 'Proposal', 'hardcopy_copies' => 2]))->assertSessionHasNoErrors();
    expect($this->proposal->approvals()->count())->toBe(1)->and($this->proposal->fresh()->status)->toBe('IN_REVIEW');
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, 'approved'))->assertForbidden();
    $task = SubmissionAdminFollowUp::sole();
    $this->actingAs($this->student)->put(route('submission-follow-ups.update', $task), ['status' => 'DONE', 'expected_revision' => 0])->assertForbidden();
    $this->actingAs($this->admin)->put(route('submission-follow-ups.update', $task), ['status' => 'DONE', 'notes' => 'Permintaan dipenuhi.', 'expected_revision' => 0])->assertSessionHasNoErrors();
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, 'approved'))->assertSessionHasNoErrors();
    expect($this->proposal->fresh()->status)->toBe('APPROVED');
})->with(['meeting', 'hardcopy', 'return_admin']);

test('invalid geometry visibility stale epochs cross submission files and modified bytes fail closed', function () {
    v5Forward($this);
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, 'revision_requested', ['visibility' => 'INTERNAL']))->assertSessionHasErrors('visibility');
    $bad = v5Review($this);
    $bad['annotations'][0]['x'] = 2;
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $bad)->assertSessionHasErrors();
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, 'note', ['expected_epoch' => 99]))->assertStatus(409);
    $other = Submission::factory()->create();
    $foreign = SubmissionFile::factory()->create(['submission_id' => $other->id]);
    $this->get(route('submissions.reviews.source', [$this->proposal, $foreign]))->assertNotFound();
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this))->assertSessionHasNoErrors();
    Storage::disk('submissions')->put($this->file->file_path, "%PDF-1.4\nMODIFIED\n%%EOF");
    $this->get(route('submissions.reviews.show', [$this->proposal, $this->file]))->assertStatus(409);
});

test('failed audit rolls back review annotations approval tasks and notifications together', function () {
    v5Forward($this);
    $notifications = DB::table('notifications')->count();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('Audit unavailable'));
    expect(fn () => app(SavePdfReviewAction::class)->execute($this->head, $this->proposal, $this->file, v5Review($this, 'approved')))->toThrow(RuntimeException::class);
    expect(SubmissionReview::count())->toBe(0)->and(SubmissionPdfAnnotation::count())->toBe(0)->and(SubmissionAdminFollowUp::count())->toBe(0)->and(DB::table('notifications')->count())->toBe($notifications)
        ->and($this->proposal->fresh()->status)->toBe('IN_REVIEW')->and($this->proposal->approvals()->count())->toBe(1);
});

test('contact setting rejects account selectors normalizes numbers and WhatsApp stays a manual safe link', function () {
    $this->actingAs($this->student)->get(route('submission-settings'))->assertForbidden();
    $payload = ['operation' => 'contact', 'recipient_name' => 'Admin LPKA', 'phone' => '081234567890', 'default_message' => SubmissionWhatsApp::DEFAULT_MESSAGE, 'is_active' => true];
    $this->actingAs($this->admin)->post(route('submission-settings.store'), $payload)->assertSessionHasNoErrors();
    expect(SubmissionContactSetting::sole()->phone)->toBe('6281234567890');
    $this->get(route('submission-settings'))->assertOk()->assertSee('Uji WhatsApp');
    $this->post(route('submission-settings.store'), $payload + ['recipient_id' => $this->student->id])->assertSessionHasErrors('recipient_id');
    $this->post(route('submission-settings.store'), array_replace($payload, ['contact_source' => 'account', 'recipient_id' => $this->student->id]))->assertSessionHasErrors('recipient_id');
    $this->post(route('submission-settings.store'), array_replace($payload, ['phone' => 'javascript:alert(1)']))->assertSessionHasErrors('phone');
    $wa = app(SubmissionWhatsApp::class)->forSubmission($this->student, $this->proposal);
    expect($wa['url'])->toStartWith('https://wa.me/6281234567890?text=')->toContain(rawurlencode($this->proposal->tracking_code))->not->toContain('token');
    $this->post(route('submission-settings.store'), array_replace($payload, ['phone' => '+628999999999']))->assertSessionHasNoErrors();
    expect(app(SubmissionWhatsApp::class)->forSubmission($this->student, $this->proposal)['url'])->toStartWith('https://wa.me/628999999999?text=');
    SubmissionContactSetting::sole()->update(['is_active' => false]);
    expect(app(SubmissionWhatsApp::class)->forSubmission($this->student, $this->proposal)['url'])->toBeNull();
    v5Forward($this);
    expect(app(SubmissionWhatsApp::class)->forSubmission($this->head, $this->proposal)['url'])->toBeNull();
    expect(app(SubmissionWhatsApp::class)->forSubmission($this->admin, $this->proposal)['url'])->toStartWith('https://wa.me/6281234567890?text=');
});

test('settings and new snapshots preserve historic proposals and reject another service or missing final authority', function () {
    $legacy = Submission::factory()->create(['service_type_id' => $this->service->id]);
    $before = $legacy->fresh()->getAttributes();
    $this->actingAs($this->admin)->post(route('submission-settings.store'), ['operation' => 'proposal', 'service_type_id' => $this->service->id, 'enabled' => true, 'direct' => false, 'division' => true])->assertSessionHasNoErrors();
    expect($legacy->fresh()->getAttributes())->toBe($before)->and($legacy->fresh()->getAttribute('proposal_v5'))->toBeFalse()->and($this->proposal->fresh()->getAttribute('proposal_direct_allowed'))->toBeTrue();
    $other = ServiceType::factory()->create();
    $this->post(route('submission-settings.store'), ['operation' => 'proposal', 'service_type_id' => $other->id, 'enabled' => true, 'direct' => true, 'division' => true])->assertForbidden();
});

test('internal annotation content is excluded from student and division responses while the source remains private', function () {
    v5Forward($this);
    $data = v5Review($this, 'note', ['visibility' => 'INTERNAL', 'applicant_message' => 'PRIVE_REVIEW_TEXT']);
    $data['annotations'][3]['comment'] = 'PRIVATE_POSITION_COMMENT';
    $this->actingAs($this->head)->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $data)->assertSessionHasNoErrors();
    foreach ([$this->student, $this->divisionHead] as $actor) {
        $this->actingAs($actor)->get(route('submissions.reviews.show', [$this->proposal, $this->file]))->assertOk()->assertDontSee('PRIVE_REVIEW_TEXT')->assertDontSee('PRIVATE_POSITION_COMMENT')->assertDontSee('INSTRUKSI_RAHASIA_ADMIN');
    }
    $this->actingAs($this->student)->get(route('submissions.reviews.source', [$this->proposal, $this->file]))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('submission-follow-ups'))->assertForbidden();
    $this->file->forceFill(['file_path' => '../private.pdf'])->save();
    $this->get(route('submissions.reviews.source', [$this->proposal, $this->file]))->assertNotFound();
});

test('inactive unverified mixed role and revoked head capabilities cannot publish reviews', function (string $state) {
    v5Forward($this);
    match ($state) {
        'inactive' => $this->head->update(['is_active' => false]),
        'unverified' => $this->head->forceFill(['email_verified_at' => null])->save(),
        'mixed' => $this->head->assignRole('mahasiswa'),
        'revoked' => Role::findByName('kepala_lpka')->revokePermissionTo('approve-head-submission'),
    };
    $response = $this->actingAs($this->head->fresh())->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this));
    if ($state === 'unverified') {
        $response->assertRedirect();
    } else {
        $response->assertForbidden();
    }
    expect(SubmissionReview::count())->toBe(0)->and(SubmissionAdminFollowUp::count())->toBe(0);
})->with(['inactive', 'unverified', 'mixed', 'revoked']);

test('proposal requires current profile identity on direct send but still permits draft storage', function (string $field) {
    $this->student->forceFill([$field => $field === 'phone' ? 'invalid-number' : (in_array($field, ['name', 'email'], true) ? '' : null)])->save();
    $payload = ['service_type_id' => $this->service->id, 'title' => 'Draf identitas belum lengkap', 'intent' => 'draft'];
    $this->actingAs($this->student)->get(route('submissions.create', ['service_type_id' => $this->service->id]))->assertOk()->assertSee('Lengkapi Profil')->assertSee('Kategori Pengusul')->assertDontSee('ORMAWA (opsional)');
    $this->post(route('submissions.store'), $payload)->assertSessionHasNoErrors();
    $draft = Submission::latest('id')->firstOrFail();
    expect($draft->status)->toBe('DRAFT');
    $this->post(route('submissions.submit', $draft))->assertSessionHasErrors('profile');
    expect($draft->fresh()->status)->toBe('DRAFT');
})->with(['name', 'nim', 'study_program', 'email', 'phone']);

test('profile validation rejects stale actor and invalid identity without trusting posted identity', function () {
    $actor = $this->student;
    User::whereKey($actor->id)->update(['study_program' => null]);
    expect(fn () => app(ProposalApplicant::class)->metadata($actor, ['study_program' => 'Injected'], true))->toThrow(ValidationException::class);
    foreach (['name' => '', 'email' => 'not-an-email', 'phone' => 'abc'] as $field => $value) {
        $actor->forceFill(['study_program' => 'Informatika', $field => $value])->save();
        expect(app(ProposalApplicant::class)->missing($actor))->not->toBeEmpty();
    }
});

test('proposal activity category and planned dates are persisted and validated before sending', function () {
    $payload = ['service_type_id' => $this->service->id, 'title' => 'Pengajuan terstruktur', 'activity_date' => '2026-11-01', 'planned_end_date' => '2026-11-02', 'activity_location' => 'Aula', 'proposer_category' => 'INDIVIDUAL', 'intent' => 'draft'];
    $this->actingAs($this->student)->post(route('submissions.store'), $payload)->assertSessionHasNoErrors();
    $draft = Submission::latest('id')->firstOrFail();
    expect($draft->getAttribute('planned_end_date'))->toBe('2026-11-02')->and($draft->getAttribute('activity_location'))->toBe('Aula')->and($draft->getAttribute('proposer_category'))->toBe('INDIVIDUAL');
    $this->put(route('submissions.metadata', $draft), ['title' => 'Revisi rencana', 'activity_date' => '2026-11-01', 'planned_end_date' => '2026-10-30'])->assertSessionHasErrors('planned_end_date');
    $this->put(route('submissions.metadata', $draft), ['title' => 'Revisi rencana', 'activity_date' => '2026-11-01', 'planned_end_date' => '2026-11-03', 'activity_location' => 'Kampus', 'proposer_category' => 'OTHER', 'proposer_name' => 'Komunitas Mahasiswa'])->assertSessionHasNoErrors();
    expect($draft->fresh()->getAttribute('proposer_name'))->toBe('Komunitas Mahasiswa');
    $this->post(route('submissions.submit', $draft))->assertSessionHasErrors();
    expect($draft->fresh()->status)->toBe('DRAFT'); // Real required PDF still enforced.
    $this->proposal->forceFill(['activity_location' => 'Overwrite sent metadata']);
    expect(fn () => $this->proposal->save())->toThrow(ValidationException::class);
});

test('organization categories reuse active master while individuals need no organization', function () {
    $org = Ormawa::factory()->create(['category' => 'UKM', 'is_active' => true]);
    $rules = app(ProposalApplicant::class);
    $data = ['activity_date' => '2026-11-01', 'planned_end_date' => '2026-11-02', 'activity_location' => 'Aula', 'proposer_category' => 'UKM', 'ormawa_id' => $org->id];
    expect($rules->metadata($this->student, $data, true)['proposer_name'])->toBe($org->name);
    expect(fn () => $rules->metadata($this->student, array_replace($data, ['proposer_category' => 'BEM']), true))->toThrow(ValidationException::class);
    expect(fn () => $rules->metadata($this->student, array_replace($data, ['ormawa_id' => null]), true))->toThrow(ValidationException::class);
    $individual = $rules->metadata($this->student, array_replace($data, ['proposer_category' => 'INDIVIDUAL', 'proposer_name' => 'Forged organization']), true);
    expect($individual['ormawa_id'])->toBeNull()->and($individual['proposer_name'])->toBeNull()->and($individual['submitter_label'])->toBe($this->student->name);
    $org->update(['is_active' => false]);
    expect(fn () => $rules->metadata($this->student, $data, true))->toThrow(ValidationException::class);
});

test('review draft saves incomplete choices privately without publishing or changing workflow', function () {
    v5Forward($this);
    $state = $this->proposal->fresh()->getAttributes();
    $notifications = DB::table('notifications')->count();
    $payload = v5Review($this, 'revision_requested', ['draft_revision' => 0, 'applicant_message' => 'PRIVATE_UNSENT_DRAFT', 'admin_instruction' => 'PRIVATE_DRAFT_INSTRUCTION', 'revision_requirements' => []]);
    $this->actingAs($this->head)->putJson(route('submissions.reviews.draft', [$this->proposal, $this->file]), $payload)->assertOk()->assertJsonPath('revision', 1);
    $this->putJson(route('submissions.reviews.draft', [$this->proposal, $this->file]), $payload)->assertOk()->assertJsonPath('revision', 1);
    expect($this->proposal->fresh()->getAttributes())->toBe($state)->and(SubmissionReview::count())->toBe(0)->and(SubmissionAdminFollowUp::count())->toBe(0)->and(DB::table('notifications')->count())->toBe($notifications);
    $this->get(route('submissions.reviews.show', [$this->proposal, $this->file]))->assertOk()->assertSee('PRIVATE_UNSENT_DRAFT')->assertSee('Simpan Draft Review')->assertSee('Kirim Keputusan')->assertSee('data-pdf-confirm', false);
    foreach ([$this->admin, $this->student, $this->divisionHead, User::factory()->create()->assignRole('kepala_lpka')] as $actor) {
        $this->actingAs($actor)->get(route('submissions.reviews.show', [$this->proposal, $this->file]))->assertOk()->assertDontSee('PRIVATE_UNSENT_DRAFT')->assertDontSee('PRIVATE_DRAFT_INSTRUCTION');
    }
    $this->actingAs($this->student)->putJson(route('submissions.reviews.draft', [$this->proposal, $this->file]), $payload)->assertForbidden();
});

test('draft optimistic revisions prevent overwrites and final submission consumes only matching draft once', function () {
    v5Forward($this);
    $url = route('submissions.reviews.draft', [$this->proposal, $this->file]);
    $data = v5Review($this, 'approved', ['draft_revision' => 0]);
    $this->actingAs($this->head)->putJson($url, $data)->assertOk()->assertJsonPath('revision', 1);
    $this->putJson($url, array_replace($data, ['applicant_message' => 'Stale change']))->assertStatus(409);
    $data = array_replace($data, ['draft_revision' => 1, 'applicant_message' => 'Updated draft']);
    $this->putJson($url, $data)->assertOk()->assertJsonPath('revision', 2);
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $data)->assertStatus(409);
    $data['draft_revision'] = 2;
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $data)->assertSessionHasNoErrors();
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), $data)->assertSessionHasNoErrors();
    expect(SubmissionReview::count())->toBe(1)->and(SubmissionAdminFollowUp::count())->toBe(1)->and(SubmissionReviewDraft::sole()->getAttribute('submitted_at'))->not->toBeNull();
    $this->putJson($url, $data)->assertForbidden();
});

test('draft geometry stale epoch and audit failure cannot bypass safety', function () {
    v5Forward($this);
    $data = v5Review($this, 'note', ['draft_revision' => 0]);
    $url = route('submissions.reviews.draft', [$this->proposal, $this->file]);
    $this->actingAs($this->head)->putJson($url, array_replace($data, ['expected_epoch' => 99]))->assertStatus(409);
    $bad = $data;
    $bad['annotations'][0]['x'] = 2;
    $this->putJson($url, $bad)->assertUnprocessable();
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit failed'));
    expect(fn () => app(SavePdfReviewDraftAction::class)->execute($this->head, $this->proposal, $this->file, $data))->toThrow(RuntimeException::class);
    expect(SubmissionReviewDraft::count())->toBe(0)->and(SubmissionReview::count())->toBe(0);
});

test('return to admin moves the real queue and operational task resumes head without rewriting decisions', function () {
    v5Forward($this);
    $url = route('submissions.reviews.store', [$this->proposal, $this->file]);
    $this->actingAs($this->head)->post($url, v5Review($this, 'return_admin', ['admin_instruction' => '']))->assertSessionHasErrors('admin_instruction');
    $this->post($url, v5Review($this, 'return_admin'))->assertSessionHasNoErrors();
    $root = $this->proposal->fresh();
    expect($root->currentWorkflowStep->role_key)->toBe('super_admin')->and(app(SubmissionAccessQuery::class)->workflowQueue($this->admin)->pluck('id')->all())->toContain($root->id);
    $task = SubmissionAdminFollowUp::sole();
    $this->actingAs($this->admin)->put(route('submission-follow-ups.update', $task), ['status' => 'IN_PROGRESS', 'notes' => 'Koordinasi sedang dilakukan', 'expected_revision' => 0])->assertSessionHasNoErrors();
    expect($task->fresh()->status)->toBe('IN_PROGRESS')->and($root->approvals()->count())->toBe(1);
    $this->get(route('submissions.show', $root))->assertOk()->assertSee('Koordinasikan permintaan')->assertSee('Dikerjakan')->assertSee('https://wa.me/6281234567890', false);
    $this->put(route('submission-follow-ups.update', $task), ['status' => 'DONE', 'notes' => 'Koordinasi terpenuhi', 'expected_revision' => 1])->assertSessionHasNoErrors();
    expect($root->fresh()->currentWorkflowStep->role_key)->toBe('kepala_lpka')->and($root->fresh()->getAttribute('review_resume_step_id'))->toBeNull()->and($root->approvals()->count())->toBe(1);
});

test('detail limits student to four tabs and shows LPJ only after final approval', function () {
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('Yang Perlu Dilakukan Sekarang')->assertSee('data-v5-tab="documents"', false)->assertDontSee('data-v5-tab="actions"', false)->assertDontSee('SETELAH ACC');
    v5Forward($this);
    $this->actingAs($this->head)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('Silakan periksa dokumen')->assertSee('data-v5-tab="actions"', false);
    $this->post(route('submissions.reviews.store', [$this->proposal, $this->file]), v5Review($this, 'approved'))->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get(route('submissions.show', $this->proposal))->assertOk()->assertSee('SETELAH ACC')->assertDontSee('data-v5-tab="actions"', false);
});

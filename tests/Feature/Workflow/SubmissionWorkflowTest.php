<?php

use App\Actions\Submissions\CreateSubmissionAction;
use App\Models\Division;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

function workflowStudent(): User
{
    return User::factory()->create()->assignRole('mahasiswa');
}

function workflowPdf(string $name = 'revisi.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

/** @param list<string> $roles
 * @return array{0: ServiceType, 1: list<ServiceWorkflowStep>}
 */
function configuredWorkflow(array $roles = ['super_admin', 'kepala_bagian']): array
{
    $service = ServiceType::factory()->create();
    $steps = [];
    foreach ($roles as $index => $role) {
        $steps[] = $service->workflowSteps()->create(['step_order' => $index + 1, 'role_key' => $role, 'name' => 'Tahap '.($index + 1), 'is_required' => true]);
    }

    return [$service, $steps];
}

/** @param list<ServiceRequirement> $requirements */
function workflowSubmission(ServiceType $service, User $student, array $requirements = []): Submission
{
    $uploads = [];
    foreach ($requirements as $requirement) {
        $uploads[$requirement->id] = workflowPdf($requirement->document_code.'-v1.pdf');
    }

    return app(CreateSubmissionAction::class)->execute($service, ['title' => 'Pengajuan tahap'], $uploads, $student, true);
}

function reviewer(string $role, ?int $divisionId = null): User
{
    if ($role === 'kepala_bagian' && $divisionId === null) {
        $divisionId = Division::factory()->create()->id;
    }

    return User::factory()->create(['division_id' => $divisionId])->assignRole($role);
}

beforeEach(function () {
    Storage::fake('submissions');
});

test('configured super admin, division head, and head lpka steps record approvals and complete the submission', function () {
    [$service, $steps] = configuredWorkflow(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $headLpka = reviewer('kepala_lpka');
    $admin = reviewer('super_admin');
    $submission = workflowSubmission($service, $student);

    $this->actingAs($admin)->get(route('workflow.queue'))->assertOk()->assertSee($submission->title);
    $this->post(route('workflow.verify', $submission), ['notes' => 'Berkas diperiksa'])->assertRedirect(route('submissions.show', $submission));
    expect($submission->fresh()->current_workflow_step_id)->toBe($steps[1]->id)
        ->and($submission->fresh()->status)->toBe('IN_REVIEW')
        ->and($submission->approvals()->firstOrFail()->decision)->toBe('approved')
        ->and($submission->histories()->reorder()->latest('id')->firstOrFail()->action)->toBe('ADMIN_VERIFIED');

    $this->actingAs($head)->get(route('workflow.queue'))->assertOk()->assertSee($submission->title);
    $this->post(route('workflow.decide', $submission), ['decision' => 'approved', 'notes' => 'Sesuai'])->assertRedirect();
    expect($submission->fresh()->current_workflow_step_id)->toBe($steps[2]->id);
    $this->actingAs($headLpka)->get(route('workflow.queue'))->assertOk()->assertSee($submission->title);
    $this->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();

    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->fresh()->current_workflow_step_id)->toBeNull()
        ->and($submission->fresh()->completed_at)->not->toBeNull()->and($submission->approvals()->count())->toBe(3)
        ->and($submission->histories()->pluck('action')->all())->toBe(['CREATED', 'SUBMITTED', 'ADMIN_VERIFIED', 'APPROVED', 'APPROVED', 'COMPLETED'])
        ->and($student->notifications()->count())->toBeGreaterThanOrEqual(3);
});

test('a service without a head lpka step completes after the division head approves', function () {
    [$service] = configuredWorkflow(['super_admin', 'kepala_bagian']);
    $student = workflowStudent();
    $admin = reviewer('super_admin');
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student);
    $this->actingAs($admin)->post(route('workflow.verify', $submission))->assertRedirect();
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(2);
});

test('a configured division head can be the first and only step without administrative verification', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $admin = reviewer('super_admin');
    $submission = workflowSubmission($service, $student);
    $this->actingAs($admin)->get(route('workflow.queue'))->assertOk()->assertDontSee($submission->title);
    $this->post(route('workflow.verify', $submission))->assertForbidden();
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(1);
});

test('workflow queue and action authorization enforce role and division boundaries', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $student = workflowStudent();
    $rightHead = reviewer('kepala_bagian', $service->division_id);
    $wrongHead = reviewer('kepala_bagian', Division::factory()->create()->id);
    $submission = workflowSubmission($service, $student);

    $this->actingAs($student)->get(route('workflow.queue'))->assertForbidden();
    $this->actingAs(reviewer('kepala_lpka'))->get(route('workflow.queue'))->assertOk()->assertDontSee($submission->title);
    $this->actingAs($wrongHead)->get(route('workflow.queue'))->assertOk()->assertDontSee($submission->title);
    $this->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertForbidden();
    $this->actingAs($wrongHead)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertForbidden();
    expect($submission->approvals()->count())->toBe(0);
    $this->actingAs($rightHead)->get(route('workflow.queue'))->assertOk()->assertSee($submission->title);
});

test('super admin cannot approve past the current head step or bypass configured order', function () {
    [$service] = configuredWorkflow(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    $student = workflowStudent();
    $admin = reviewer('super_admin');
    $submission = workflowSubmission($service, $student);
    $this->actingAs($admin)->post(route('workflow.verify', $submission))->assertRedirect();
    $this->post(route('workflow.verify', $submission))->assertForbidden();
    expect($submission->approvals()->count())->toBe(1)->and($submission->fresh()->status)->toBe('IN_REVIEW');
});

test('workflow approval records are immutable and keep each cycle separate from history', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    $approval = $submission->approvals()->firstOrFail();
    expect(fn () => $approval->update(['notes' => 'ubah']))->toThrow(LogicException::class);
    expect(fn () => $approval->delete())->toThrow(LogicException::class);
    expect($submission->fresh()->histories()->pluck('action')->last())->toBe('COMPLETED');
});

test('requesting revision records an applicant comment and stores selected requirement scope', function () {
    [$service, $steps] = configuredWorkflow(['kepala_bagian']);
    $first = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'document_code' => 'RAB', 'is_required' => false]);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student, [$first]);

    $this->actingAs($head)->post(route('workflow.decide', $submission), [
        'decision' => 'revision_requested', 'notes' => 'Mohon lengkapi dokumen.', 'revision_requirements' => [$first->id],
    ])->assertRedirect();
    $approval = $submission->approvals()->firstOrFail();
    expect($submission->fresh()->status)->toBe('REVISION_REQUIRED')->and($submission->fresh()->current_workflow_step_id)->toBe($steps[0]->id)
        ->and($approval->decision)->toBe('revision_requested')
        ->and($approval->revisionRequirements()->pluck('service_requirement_id')->all())->toBe([$first->id])
        ->and($submission->comments()->where('visibility', 'APPLICANT')->value('body'))->toBe('Mohon lengkapi dokumen.')
        ->and($student->notifications()->where('data->event', 'revision_requested')->exists())->toBeTrue();
    $this->actingAs($student)->get(route('submissions.show', $submission))->assertOk()->assertSee('Mohon lengkapi dokumen.')->assertSee('Unggah dokumen revisi');
});

test('applicant must upload every selected revision requirement before the workflow resumes', function () {
    [$service, $steps] = configuredWorkflow(['kepala_bagian', 'kepala_lpka']);
    $proposal = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $rab = ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'document_code' => 'RAB', 'is_required' => false]);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $headLpka = reviewer('kepala_lpka');
    $submission = workflowSubmission($service, $student, [$proposal, $rab]);
    $oldFiles = $submission->files()->get()->keyBy('service_requirement_id');
    $this->actingAs($head)->post(route('workflow.decide', $submission), [
        'decision' => 'revision_requested', 'notes' => 'Perbaiki proposal dan RAB.', 'revision_requirements' => [$proposal->id, $rab->id],
    ])->assertRedirect();
    $this->actingAs($student)->post(route('submissions.files.store', $submission), ['service_requirement_id' => $rab->id, 'file' => workflowPdf('rab-v2.pdf')])->assertRedirect();
    expect($submission->fresh()->status)->toBe('REVISION_REQUIRED');
    $this->post(route('submissions.files.store', $submission), ['service_requirement_id' => $proposal->id, 'file' => workflowPdf('proposal-v2.pdf')])->assertRedirect();

    $newFiles = $submission->files()->where('is_current', true)->get()->keyBy('service_requirement_id');
    expect($submission->fresh()->status)->toBe('REVISED')->and($submission->fresh()->current_workflow_step_id)->toBe($steps[0]->id)
        ->and($oldFiles[$proposal->id]->fresh()->is_current)->toBeFalse()->and($oldFiles[$rab->id]->fresh()->is_current)->toBeFalse()
        ->and($newFiles[$proposal->id]->version)->toBe(2)->and($newFiles[$rab->id]->version)->toBe(2)
        ->and($submission->histories()->where('action', 'REVISION_UPLOADED')->count())->toBe(2)
        ->and($submission->histories()->where('action', 'REVISED')->count())->toBe(1);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    expect($submission->fresh()->current_workflow_step_id)->toBe($steps[1]->id);
    $this->actingAs($headLpka)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    expect($submission->fresh()->status)->toBe('COMPLETED');
});

test('revision uploads cannot change unrequested requirements or another applicant submission', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $requested = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $unrequested = ServiceRequirement::factory()->create(['service_type_id' => $service->id, 'document_code' => 'OTHER']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student, [$requested, $unrequested]);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'revision_requested', 'notes' => 'Perbaiki.', 'revision_requirements' => [$requested->id]])->assertRedirect();
    $this->actingAs($student)->post(route('submissions.files.store', $submission), ['service_requirement_id' => $unrequested->id, 'file' => workflowPdf()])->assertSessionHasErrors('service_requirement_id');
    $this->actingAs(workflowStudent())->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requested->id, 'file' => workflowPdf()])->assertForbidden();
    expect($submission->files()->count())->toBe(2)->and($submission->fresh()->status)->toBe('REVISION_REQUIRED');
});

test('an existing submission can finish revision uploads after its service is deactivated', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student, [$requirement]);
    $this->actingAs($head)->post(route('workflow.decide', $submission), [
        'decision' => 'revision_requested', 'notes' => 'Perbaiki dokumen.', 'revision_requirements' => [$requirement->id],
    ])->assertRedirect();
    $service->update(['is_active' => false]);

    $this->actingAs($student)->post(route('submissions.files.store', $submission), [
        'service_requirement_id' => $requirement->id, 'file' => workflowPdf('revisi-setelah-nonaktif.pdf'),
    ])->assertRedirect();

    expect($submission->fresh()->status)->toBe('REVISED')
        ->and($submission->files()->where('is_current', true)->count())->toBe(1);
});

test('request revision requires a reason and a requirement from this service', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $other = ServiceRequirement::factory()->create();
    $head = reviewer('kepala_bagian', $service->division_id);
    $student = workflowStudent();
    $submission = workflowSubmission($service, $student, [$requirement]);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'revision_requested', 'revision_requirements' => [$requirement->id]])->assertSessionHasErrors('notes');
    $this->post(route('workflow.decide', $submission), ['decision' => 'revision_requested', 'notes' => 'Perbaiki.', 'revision_requirements' => [$other->id]])->assertSessionHasErrors('revision_requirements');
    expect($submission->approvals()->count())->toBe(0);
});

test('rejection stores a separate decision, applicant reason, terminal status, history, and notification', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'rejected'])->assertSessionHasErrors('notes');
    $this->post(route('workflow.decide', $submission), ['decision' => 'rejected', 'notes' => 'Tidak sesuai ketentuan.'])->assertRedirect();
    expect($submission->fresh()->status)->toBe('REJECTED')->and($submission->fresh()->current_workflow_step_id)->toBeNull()
        ->and($submission->approvals()->firstOrFail()->decision)->toBe('rejected')
        ->and($submission->comments()->where('visibility', 'APPLICANT')->value('body'))->toBe('Tidak sesuai ketentuan.')
        ->and($submission->histories()->reorder()->latest('id')->value('action'))->toBe('REJECTED')
        ->and($student->notifications()->where('data->event', 'rejected')->exists())->toBeTrue();
});

test('applicant cannot see private approval notes and cannot open another user notification', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved', 'notes' => 'Catatan internal rahasia'])->assertRedirect();
    $approval = $submission->approvals()->firstOrFail();
    $this->actingAs($student)->get(route('submissions.show', $submission))->assertOk()->assertDontSee('Catatan internal rahasia');
    expect(Gate::forUser($student)->allows('view', $approval))->toBeFalse();
    $this->actingAs($head)->get(route('notifications.index'))->assertOk();
    $otherNotification = $head->notifications()->firstOrFail();
    $this->actingAs($student)->post(route('notifications.open', $otherNotification->id))->assertNotFound();
});

test('confidential workflows reject administrative and institution-wide steps at service configuration', function () {
    $service = ServiceType::factory()->create(['is_confidential' => true]);
    $admin = reviewer('super_admin');
    $payload = ['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true];
    $this->actingAs($admin)->post(route('services.workflow.store', $service), $payload)->assertSessionHasErrors('role_key');
    $service->workflowSteps()->create(['step_order' => 1, 'role_key' => 'kepala_bagian', 'name' => 'Review KAL', 'is_required' => true]);
    $this->put(route('services.update', $service), [
        'division_id' => $service->division_id, 'code' => $service->code, 'name' => $service->name, 'slug' => $service->slug,
        'allow_guest' => 0, 'is_confidential' => 0, 'is_active' => 1,
    ])->assertRedirect();
});

test('workflow definition steps used by pending or historical decisions cannot be moved or deleted', function () {
    [$service, $steps] = configuredWorkflow(['kepala_bagian', 'kepala_lpka']);
    $admin = reviewer('super_admin');
    $submission = workflowSubmission($service, workflowStudent());
    $payload = ['step_order' => 2, 'role_key' => 'kepala_bagian', 'name' => $steps[0]->name, 'is_required' => true];
    $this->actingAs($admin)->put(route('services.workflow.update', [$service, $steps[0]]), $payload)->assertSessionHasErrors('step_order');
    $this->delete(route('services.workflow.destroy', [$service, $steps[0]]))->assertForbidden();
    expect($submission->fresh()->current_workflow_step_id)->toBe($steps[0]->id);
});

test('reviewing a stale submission cannot create a second decision after its current step advances', function () {
    [$service] = configuredWorkflow(['kepala_bagian', 'kepala_lpka']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $headLpka = reviewer('kepala_lpka');
    $submission = workflowSubmission($service, $student);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    $this->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertForbidden();
    expect($submission->approvals()->count())->toBe(1)->and($submission->fresh()->currentWorkflowStep->role_key)->toBe('kepala_lpka');
    $this->actingAs($headLpka)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    expect($submission->approvals()->count())->toBe(2);
});

test('a workflow queue only contains actionable stages and requires the current step actor', function () {
    [$service] = configuredWorkflow(['super_admin', 'kepala_bagian']);
    $student = workflowStudent();
    $admin = reviewer('super_admin');
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student);
    $this->actingAs($head)->get(route('workflow.queue'))->assertOk()->assertDontSee($submission->title);
    $this->actingAs($admin)->get(route('workflow.queue'))->assertSee($submission->title);
    $this->post(route('workflow.verify', $submission))->assertRedirect();
    $this->actingAs($head)->get(route('workflow.queue'))->assertSee($submission->title);
    $this->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    $this->get(route('workflow.queue'))->assertDontSee($submission->title);
});

test('revision requirement records reference only files from their submission history', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $requirement = ServiceRequirement::factory()->create(['service_type_id' => $service->id]);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student, [$requirement]);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'revision_requested', 'notes' => 'Revisi.', 'revision_requirements' => [$requirement->id]])->assertRedirect();
    $pivot = $submission->approvals()->firstOrFail()->revisionRequirements()->firstOrFail();
    expect($pivot->submission_file_id)->toBeNull();
    $this->actingAs($student)->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => workflowPdf('v2.pdf')])->assertRedirect();
    expect($pivot->fresh()->submission_file_id)->toBe($submission->files()->where('is_current', true)->value('id'));
});

test('submission workflow uses only configured service steps and preserves four seeded roles', function () {
    [$service, $steps] = configuredWorkflow(['kepala_bagian']);
    $submission = workflowSubmission($service, workflowStudent());
    expect($submission->currentWorkflowStep->role_key)->toBe('kepala_bagian')
        ->and(Role::orderBy('name')->pluck('name')->all())->toBe(['kepala_bagian', 'kepala_lpka', 'mahasiswa', 'super_admin'])
        ->and($steps)->toHaveCount(1)->and(Schema::hasTable('submission_approvals'))->toBeTrue();
});

test('workflow approval foreign keys prevent orphaning configured steps and submissions', function () {
    [$service] = configuredWorkflow(['kepala_bagian']);
    $student = workflowStudent();
    $head = reviewer('kepala_bagian', $service->division_id);
    $submission = workflowSubmission($service, $student);
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertRedirect();
    expect(fn () => $service->submissions()->delete())->toThrow(QueryException::class);
});

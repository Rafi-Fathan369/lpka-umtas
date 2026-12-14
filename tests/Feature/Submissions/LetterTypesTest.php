<?php

use App\Actions\Submissions\CreateSubmissionAction;
use App\Actions\Submissions\SubmitSubmissionAction;
use App\Enums\SubmissionLetterType;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('submissions');
    $this->student = User::factory()->create()->assignRole('mahasiswa');
    $this->service = ServiceType::factory()->create(['collect_letter_type' => true]);
    $this->step = ServiceWorkflowStep::factory()->for($this->service)->create(['role_key' => 'super_admin']);
    $this->requirement = ServiceRequirement::factory()->for($this->service)->create(['allowed_extensions' => ['pdf']]);
});

test('each letter choice uses the same private intake and configured workflow', function (SubmissionLetterType $type) {
    $this->actingAs($this->student)->get(route('submissions.create', ['service_type_id' => $this->service->id]))
        ->assertOk()->assertSee('Jenis surat')->assertSee($type->label());
    $this->post(route('submissions.store'), ['service_type_id' => $this->service->id, 'title' => 'Surat kegiatan',
        'letter_type' => $type->value, 'intent' => 'submit', 'files' => [$this->requirement->id => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF")]])->assertSessionHasNoErrors()->assertRedirect();
    $submission = Submission::sole();
    expect($submission->letter_type)->toBe($type)->and($submission->requires_letter_type)->toBeTrue()
        ->and($submission->status)->toBe('SUBMITTED')->and($submission->current_workflow_step_id)->toBe($this->step->id)
        ->and($submission->files()->count())->toBe(1)->and(DB::table('letter_details')->count())->toBe(0);
    $this->get(route('submissions.show', $submission))->assertOk()->assertSee($type->label());
    $this->get(route('submissions.index'))->assertOk()->assertSee($type->label());
    $admin = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($admin)->get(route('submissions.show', $submission))->assertOk()->assertSee($type->label());
    $other = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($other)->get(route('submissions.show', $submission))->assertForbidden();
})->with(SubmissionLetterType::cases());

test('missing invalid and forged types fail both HTTP and direct action without creating records', function () {
    $data = ['service_type_id' => $this->service->id, 'title' => 'Surat', 'intent' => 'submit'];
    $this->actingAs($this->student)->post(route('submissions.store'), $data)->assertSessionHasErrors('letter_type');
    $this->post(route('submissions.store'), $data + ['letter_type' => 'PALSU'])->assertSessionHasErrors('letter_type');
    $this->post(route('submissions.store'), $data + ['letter_type' => 'UNDANGAN', 'requires_letter_type' => false])->assertSessionHasErrors('requires_letter_type');
    expect(fn () => app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Surat', 'letter_type' => 'PALSU'], [], $this->student, true))->toThrow(ValidationException::class);
    expect(Submission::count())->toBe(0);
});

test('draft choice is editable and required on sending even after the service setting changes', function () {
    $draft = app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Draf surat'], [], $this->student, false);
    $this->service->update(['collect_letter_type' => false]);
    $this->actingAs($this->student)->get(route('submissions.show', $draft))->assertOk()->assertSee('Jenis surat');
    $this->post(route('submissions.submit', $draft))->assertSessionHasErrors('letter_type');
    $this->put(route('submissions.metadata', $draft), ['title' => 'Draf surat', 'letter_type' => 'PEMINJAMAN'])->assertSessionHasNoErrors();
    expect($draft->fresh()->letter_type)->toBe(SubmissionLetterType::PEMINJAMAN);
    $this->put(route('submissions.metadata', $draft), ['title' => 'Draf surat', 'letter_type' => 'INVALID'])->assertSessionHasErrors('letter_type');
    expect($draft->fresh()->letter_type)->toBe(SubmissionLetterType::PEMINJAMAN);
});

test('old submissions retain their original contract and sent letter types cannot be rewritten', function () {
    $old = Submission::factory()->create(['service_type_id' => $this->service->id, 'division_id' => $this->service->division_id,
        'user_id' => $this->student->id, 'status' => 'DRAFT']);
    $this->requirement->update(['is_required' => false]);
    app(SubmitSubmissionAction::class)->execute($old, $this->student);
    expect($old->fresh()->status)->toBe('SUBMITTED')->and($old->fresh()->requires_letter_type)->toBeFalse()->and($old->fresh()->letter_type)->toBeNull();
    $draft = app(CreateSubmissionAction::class)->execute($this->service, ['title' => 'Surat baru', 'letter_type' => 'UNDANGAN'], [], $this->student, true);
    expect(fn () => $draft->update(['letter_type' => 'LAINNYA']))->toThrow(ValidationException::class);
    expect(fn () => $old->update(['requires_letter_type' => true]))->toThrow(ValidationException::class);
    $this->actingAs($this->student)->put(route('submissions.metadata', $draft), ['title' => 'Ubah', 'letter_type' => 'LAINNYA'])->assertForbidden();
    expect($draft->fresh()->letter_type)->toBe(SubmissionLetterType::UNDANGAN);
});

test('other services have no letter picker and cannot accept injected letter metadata', function () {
    $ordinary = ServiceType::factory()->create();
    $this->actingAs($this->student)->get(route('submissions.create', ['service_type_id' => $ordinary->id]))->assertOk()->assertDontSee('name="letter_type"', false);
    $this->post(route('submissions.store'), ['service_type_id' => $ordinary->id, 'title' => 'Layanan lain', 'intent' => 'draft', 'letter_type' => 'UNDANGAN'])->assertSessionHasErrors('letter_type');
    expect(fn () => app(CreateSubmissionAction::class)->execute($ordinary, ['title' => 'Lain', 'letter_type' => 'UNDANGAN'], [], $this->student, false))->toThrow(ValidationException::class);
    expect(Submission::count())->toBe(0);
});

test('only administrators configure the picker and unsupported profiles fail safely', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = $this->service;
    $data = ['name' => $service->name, 'code' => $service->code, 'slug' => $service->slug, 'division_id' => $service->division_id,
        'allow_guest' => false, 'is_confidential' => false, 'is_active' => true, 'collect_letter_type' => false];
    $this->actingAs($admin)->get(route('services.edit', $service))->assertOk()->assertSee('Tampilkan pilihan jenis surat');
    $this->put(route('services.update', $service), $data)->assertSessionHasNoErrors();
    expect($service->fresh()->collect_letter_type)->toBeFalse();
    foreach (['mahasiswa', 'kepala_bagian', 'kepala_lpka'] as $role) {
        $actor = User::factory()->create(['division_id' => $service->division_id])->assignRole($role);
        $this->actingAs($actor)->put(route('services.update', $service), array_replace($data, ['collect_letter_type' => true]))->assertForbidden();
    }
    expect(fn () => ServiceType::factory()->create(['collect_letter_type' => true, 'submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://example.org/form']))->toThrow(ValidationException::class);
    expect(fn () => ServiceType::factory()->create(['collect_letter_type' => true, 'form_profile' => 'ORMAWA_SK']))->toThrow(ValidationException::class);
});

test('an ordinary proposal follows its configured reviewers without starting a legacy proposal LPJ flow', function (bool $throughDivision) {
    $service = ServiceType::factory()->create(['name' => 'Proposal', 'collect_letter_type' => false,
        'division_id' => $throughDivision ? $this->service->division_id : null]);
    $roles = $throughDivision ? ['super_admin', 'kepala_bagian', 'kepala_lpka'] : ['super_admin', 'kepala_lpka'];
    $steps = [];
    foreach ($roles as $index => $role) {
        $steps[] = ServiceWorkflowStep::factory()->for($service)->create(['step_order' => $index + 1, 'role_key' => $role]);
    }
    $requirement = ServiceRequirement::factory()->for($service)->create(['name' => 'Dokumen Proposal', 'allowed_extensions' => ['pdf']]);
    $admin = User::factory()->create()->assignRole('super_admin');
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $division = User::factory()->create(['division_id' => $service->division_id ?? $this->service->division_id])->assignRole('kepala_bagian');
    $actors = ['super_admin' => $admin, 'kepala_bagian' => $division, 'kepala_lpka' => $head];
    $this->actingAs($this->student)->get(route('submissions.create', ['service_type_id' => $service->id]))->assertOk()->assertDontSee('name="letter_type"', false);
    $this->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Proposal kegiatan biasa', 'intent' => 'submit',
        'files' => [$requirement->id => UploadedFile::fake()->createWithContent('proposal.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF")]])->assertSessionHasNoErrors();
    $submission = Submission::sole();
    $this->actingAs($head)->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertForbidden();
    foreach ($roles as $index => $role) {
        expect($submission->fresh()->current_workflow_step_id)->toBe($steps[$index]->id);
        $this->actingAs($actors[$role])->post(route($role === 'super_admin' ? 'workflow.verify' : 'workflow.decide', $submission), ['decision' => 'approved'])->assertSessionHasNoErrors()->assertRedirect();
    }
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(count($roles))
        ->and($submission->fresh()->letter_type)->toBeNull()->and($submission->fresh()->getAttribute('proposal_v5'))->toBeFalse()
        ->and(DB::table('proposal_follow_ups')->count())->toBe(0);
    $this->actingAs($this->student)->get(route('submissions.show', $submission))->assertOk();
})->with([false, true]);

<?php

use App\Models\Division;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function dualServicePayload(ServiceType $service, array $overrides = []): array
{
    return array_replace($service->only(['name', 'code', 'slug', 'description', 'division_id', 'is_active', 'is_public', 'allow_guest', 'is_confidential']), $overrides);
}

function dualServicePdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
}

beforeEach(function () {
    Storage::fake('submissions');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->student = User::factory()->create()->assignRole('mahasiswa');
});

test('external draft activation only requires its safe destination and never creates an internal submission', function (string $profile) {
    $this->actingAs($this->admin)->post(route('services.store'), ['name' => 'External '.$profile, 'code' => 'EXT_'.$profile,
        'division_id' => null, 'submission_method' => 'EXTERNAL_LINK', 'form_profile' => $profile])->assertSessionHasNoErrors();
    $service = ServiceType::where('code', 'EXT_'.$profile)->sole();
    expect($service->is_active)->toBeFalse()->and($service->external_url)->toBeNull();
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasErrors('service');
    expect(session('errors')->first('service'))->toContain('URL formulir eksternal');
    $url = 'https://forms.example.test/'.$service->slug.'?ref=lpka&lang=id';
    $this->put(route('services.update', $service), dualServicePayload($service, ['external_url' => $url]))->assertSessionHasNoErrors();
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasNoErrors();
    expect($service->fresh()->is_active)->toBeTrue()->and($service->requirements()->count())->toBe(0)->and($service->workflowSteps()->count())->toBe(0);
    $page = $this->actingAs($this->student)->get(route('student-services.show', $service->slug))->assertOk()
        ->assertSee('Buka Formulir')->assertSee('href="'.e($url).'" target="_blank" rel="noopener noreferrer"', false)->assertDontSee('Ajukan Sekarang');
    $this->get(route('public.service', $service->slug))->assertOk()->assertSee(e($url), false);
    $this->get(route('submissions.create', ['service_type_id' => $service->id]))->assertNotFound();
    $this->postJson(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Forged external submission', 'intent' => 'draft'])->assertUnprocessable();
    expect(Submission::count())->toBe(0);
    $this->actingAs($this->admin)->put(route('services.update', $service), dualServicePayload($service->fresh(), ['submission_method' => 'INTERNAL']))->assertSessionHasErrors();
    expect($service->fresh()->submission_method->value)->toBe('EXTERNAL_LINK');
})->with(['STANDARD', 'LPJ', 'ORMAWA_SK', 'CORRESPONDENCE']);

test('internal proposal and LPJ complete the configured division workflow with private revisions and applicant history', function (string $profile, string $code) {
    $division = Division::factory()->create();
    $head = User::factory()->create(['division_id' => $division->id])->assignRole('kepala_bagian');
    $foreign = User::factory()->create(['division_id' => Division::factory()->create()->id])->assignRole('kepala_bagian');
    $this->actingAs($this->admin)->post(route('services.store'), ['name' => 'Internal '.$code, 'code' => $code, 'division_id' => $division->id,
        'submission_method' => 'INTERNAL', 'form_profile' => $profile])->assertSessionHasNoErrors();
    $service = ServiceType::where('code', $code)->sole();
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasErrors('service');
    $this->post(route('services.requirements.store', $service), ['name' => 'Dokumen resmi', 'document_code' => 'DOC', 'description' => 'Satu PDF lengkap',
        'is_required' => true, 'allowed_extensions' => ['pdf'], 'max_size_mb' => 20, 'sort_order' => 1])->assertSessionHasNoErrors();
    foreach (['super_admin', 'kepala_bagian'] as $i => $role) {
        $this->post(route('services.workflow.store', $service), ['step_order' => $i + 1, 'role_key' => $role, 'name' => 'Pemeriksaan '.$role, 'is_required' => true])->assertSessionHasNoErrors();
    }
    $this->post(route('services.lifecycle', [$service, 'reactivate']))->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get(route('student-services.show', $service->slug))->assertOk()->assertSee('Ajukan Sekarang')
        ->assertSee(route('submissions.create', ['service_type_id' => $service->id]), false)->assertDontSee('Buka Formulir');
    $this->get(route('submissions.create', ['service_type_id' => $service->id]))->assertOk()->assertSee('Dokumen resmi');
    $requirement = $service->requirements()->sole();
    $metadata = $profile === 'LPJ' ? ['activity_date' => '2026-10-20', 'submitter_type' => 'MAHASISWA'] : [];
    $this->post(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Kegiatan internal resmi', 'intent' => 'submit',
        'files' => [$requirement->id => dualServicePdf()]] + $metadata)->assertSessionHasNoErrors();
    $submission = Submission::sole();
    $file = $submission->files()->sole();
    $this->actingAs($foreign)->get(route('submissions.show', $submission))->assertForbidden();
    $this->get(route('submissions.files.download', $file))->assertForbidden();
    $this->actingAs($head)->postJson(route('workflow.decide', $submission), ['decision' => 'approved'])->assertForbidden();
    $this->actingAs($this->admin)->get(route('workflow.queue'))->assertOk()->assertSee($submission->title);
    $this->post(route('submissions.comments.store', $submission), ['visibility' => 'INTERNAL', 'body' => 'PRIVATE-STAFF-NOTE'])->assertSessionHasNoErrors();
    $this->post(route('workflow.decide', $submission), ['decision' => 'revision_requested', 'notes' => 'Perbaiki halaman anggaran', 'revision_requirements' => [$requirement->id]])->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get(route('student-services.index', ['tab' => 'applications']))->assertOk()
        ->assertSee('Perbaiki halaman anggaran')->assertSee('Perbaiki')->assertDontSee('PRIVATE-STAFF-NOTE');
    $this->get(route('submissions.show', $submission))->assertOk()->assertSee('Perbaiki halaman anggaran')->assertDontSee('PRIVATE-STAFF-NOTE');
    $this->post(route('submissions.files.store', $submission), ['service_requirement_id' => $requirement->id, 'file' => dualServicePdf()])->assertSessionHasNoErrors();
    expect($submission->fresh()->status)->toBe('REVISED')->and($submission->files()->count())->toBe(2);
    Storage::disk('submissions')->assertExists($file->file_path);
    // Switching channels changes new intake only. The pending internal review remains actionable.
    $this->actingAs($this->admin)->get(route('services.edit', $service))->assertOk()->assertSee('pengajuan internal yang belum selesai');
    $this->put(route('services.update', $service), dualServicePayload($service, ['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/new-intake']))->assertSessionHasNoErrors();
    $this->post(route('workflow.verify', $submission))->assertSessionHasNoErrors();
    expect($submission->fresh()->status)->toBe('IN_REVIEW');
    $this->actingAs($head)->get(route('workflow.queue'))->assertOk()->assertSee($submission->title);
    $this->post(route('workflow.decide', $submission), ['decision' => 'approved'])->assertSessionHasNoErrors();
    expect($submission->fresh()->status)->toBe('COMPLETED')->and($submission->approvals()->count())->toBe(3)
        ->and($submission->fresh()->submission_method->value)->toBe('INTERNAL');
    $this->actingAs($this->student)->get(route('student-services.index', ['tab' => 'applications']))->assertOk()->assertSee('Kegiatan internal resmi');
    $this->get(route('submissions.show', $submission))->assertOk();
    $other = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($other)->get(route('student-services.index', ['tab' => 'applications']))->assertOk()->assertDontSee('Kegiatan internal resmi');
    $this->get(route('submissions.files.download', $file))->assertForbidden();
    if ($profile === 'LPJ') {
        $this->actingAs($this->admin)->get(route('administrative-archive.index', ['kind' => 'LPJ']))->assertOk()->assertSee('Kegiatan internal resmi');
    }
})->with([['STANDARD', 'PROP'], ['LPJ', 'LPJ_TEST']]);

test('external conversion back to internal requires workflow while both methods can remain active', function () {
    $external = ServiceType::factory()->create(['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/external']);
    $internal = ServiceType::factory()->create(['is_active' => false]);
    $this->actingAs($this->admin)->put(route('services.update', $external), dualServicePayload($external, ['submission_method' => 'INTERNAL']))->assertSessionHasErrors('service');
    $external->workflowSteps()->create(['step_order' => 1, 'role_key' => 'super_admin', 'name' => 'Verifikasi', 'is_required' => true]);
    $this->put(route('services.update', $external), dualServicePayload($external, ['submission_method' => 'INTERNAL', 'external_url' => null]))->assertSessionHasNoErrors();
    $internal->workflowSteps()->create(['step_order' => 1, 'role_key' => 'kepala_lpka', 'name' => 'Keputusan Kepala', 'is_required' => true]);
    $this->post(route('services.lifecycle', [$internal, 'reactivate']))->assertSessionHasNoErrors();
    $this->put(route('services.update', $external), dualServicePayload($external->fresh(), ['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.test/current']))->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get(route('student-services.index'))->assertOk()->assertSee($external->name)->assertSee($internal->name)
        ->assertSee('Internal · Website')->assertSee('Eksternal · Tautan');
    $this->get(route('student-services.show', $internal->slug))->assertOk()->assertSee('Ajukan Sekarang');
    $this->get(route('student-services.show', $external->slug))->assertOk()->assertSee('Buka Formulir');
    expect(Submission::count())->toBe(0);
});

test('achievement registration stays in its own module even if its catalogue method is internal', function () {
    $division = Division::where('code', 'PMB')->first() ?? Division::factory()->create(['code' => 'PMB']);
    $service = ServiceType::factory()->create(['division_id' => $division->id, 'achievement_register_enabled' => true, 'submission_method' => 'INTERNAL']);
    $this->actingAs($this->student)->get(route('public.service', $service->slug))->assertOk()->assertSee(route('achievements.create'), false);
    $this->get(route('submissions.create', ['service_type_id' => $service->id]))->assertNotFound();
    $this->postJson(route('submissions.store'), ['service_type_id' => $service->id, 'title' => 'Wrong domain', 'intent' => 'draft'])->assertUnprocessable();
    expect(Submission::count())->toBe(0);
});

<?php

use App\Actions\Services\SetupRevisionV2ServicesAction;
use App\Actions\Submissions\CompleteSubmissionAction;
use App\Models\Division;
use App\Models\Ormawa;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\ServiceMasterSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([DivisionSeeder::class, ServiceMasterSeeder::class]);
    Storage::fake('submissions');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
    $this->divisionHead = User::factory()->create(['division_id' => Division::where('code', 'PMB')->sole()->id])->assignRole('kepala_bagian');
    $this->student = User::factory()->create()->assignRole('mahasiswa');
    app(SetupRevisionV2ServicesAction::class)->execute($this->admin, ['lpj_division' => 'PMB', 'lpj_workflow' => 'division', 'sk_division' => 'PMB', 'sk_workflow' => 'head', 'sk_requirement' => 'Permohonan SK']);
});

test('operational LPJ and SK journeys use chosen final authority and preserve decisions and files', function (string $code) {
    $service = ServiceType::where('code', $code)->sole();
    $payload = ['service_type_id' => $service->id, 'intent' => 'submit', 'title' => 'Kegiatan mahasiswa', 'files' => [$service->requirements()->sole()->id => UploadedFile::fake()->createWithContent('pengajuan.pdf', "%PDF-1.4\n%%EOF")]];
    $payload += $code === 'LPJ' ? ['activity_date' => '2026-10-09'] : ['ormawa_id' => Ormawa::factory()->create(['is_active' => true])->id];
    $this->actingAs($this->student)->get(route('submissions.create', ['service_type_id' => $service->id]))->assertOk();
    $this->post(route('submissions.store'), $payload)->assertSessionHasNoErrors();
    $root = Submission::sole();
    expect($root->status)->toBe('SUBMITTED')->and($root->files()->count())->toBe(1);
    $originalFile = $root->files()->sole();
    $this->actingAs($this->admin)->post(route('workflow.verify', $root), ['notes' => 'Dokumen lengkap'])->assertSessionHasNoErrors();
    $this->post(route('workflow.decide', $root), ['decision' => 'approved', 'notes' => 'Tidak berwenang'])->assertForbidden();
    expect(fn () => app(CompleteSubmissionAction::class)->execute($root, $this->admin, 'APPROVED'))->toThrow(AuthorizationException::class);
    expect(fn () => DB::transaction(fn () => app(CompleteSubmissionAction::class)->execute($root, $this->admin, 'APPROVED')))->toThrow(AuthorizationException::class);
    $step = $service->workflowSteps()->where('role_key', 'kepala_bagian')->sole();
    $this->put(route('services.workflow.update', [$service, $step]), ['step_order' => $step->step_order, 'role_key' => 'super_admin', 'name' => 'Perubahan tidak aman', 'is_required' => true])->assertSessionHasErrors();
    expect($step->fresh()->role_key)->toBe('kepala_bagian');
    $foreign = User::factory()->create(['division_id' => Division::where('code', 'KWI')->sole()->id])->assignRole('kepala_bagian');
    $this->actingAs($foreign)->post(route('workflow.decide', $root), ['decision' => 'approved', 'notes' => 'Bagian lain'])->assertForbidden();
    $this->actingAs($this->divisionHead)->post(route('workflow.decide', $root), ['decision' => 'approved', 'notes' => 'Disetujui bagian'])->assertSessionHasNoErrors();
    if ($code === 'SK_ORMAWA') {
        expect($root->fresh()->status)->toBe('IN_REVIEW');
        $this->actingAs($this->admin)->post(route('submissions.outputs.store', $root), ['file' => UploadedFile::fake()->createWithContent('terbit.pdf', "%PDF-1.4\n%%EOF"), 'document_number' => 'SK/2026/1', 'document_date' => '2026-10-09'])->assertForbidden();
        $this->actingAs($this->head)->post(route('workflow.decide', $root), ['decision' => 'approved', 'notes' => 'Keputusan final'])->assertSessionHasNoErrors();
    }
    expect($root->fresh()->status)->toBe('COMPLETED')->and($root->approvals()->count())->toBe($code === 'LPJ' ? 2 : 3)
        ->and(Storage::disk('submissions')->exists($originalFile->file_path))->toBeTrue();
    $this->actingAs($this->student)->get(route('submissions.show', $root))->assertOk()->assertSee('Selesai');
})->with(['LPJ', 'SK_ORMAWA']);

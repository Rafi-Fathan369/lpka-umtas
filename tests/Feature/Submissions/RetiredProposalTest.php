<?php

use App\Actions\Submissions\CreateSubmissionAction;
use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Notifications\SubmissionWorkflowNotification;
use App\Services\PublicWebsite\PublicServicePresentation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('submissions');
    $this->student = User::factory()->create()->assignRole('mahasiswa');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->proposal = ServiceType::factory()->create(['code' => 'PROP']);
    $this->step = ServiceWorkflowStep::factory()->for($this->proposal)->create(['role_key' => 'super_admin']);
    $this->legacy = Submission::factory()->create(['service_type_id' => $this->proposal->id, 'user_id' => $this->student->id,
        'division_id' => $this->proposal->division_id, 'status' => 'SUBMITTED', 'current_workflow_step_id' => $this->step->id,
        'title' => 'Retired internal proposal']);
});

test('compatibility URLs do not introduce duplicate route names', function () {
    $names = collect(Route::getRoutes())->map(fn ($route) => $route->getName())->filter();
    expect($names->duplicates()->all())->toBe([]);
});

test('compatibility GET locations lead to the appropriate operational page', function (string $path, string $destination) {
    $this->actingAs($this->admin)->get($path)->assertRedirect(route($destination));
})->with([['/dashboard/workflow', 'workflow.queue'], ['/dashboard/pengajuan/proposal-lpj', 'workflow.queue'], ['/dashboard/workflow/tindak-lanjut', 'public.services'], ['/dashboard/pengajuan/999/review/999', 'public.services']]);

test('exclusive legacy mutation endpoints are gone even with a valid authenticated administrator', function (string $method, string $path) {
    $this->actingAs($this->admin)->json($method, $path, [])->assertGone();
    expect(DB::table('submission_reviews')->count())->toBe(0)
        ->and(DB::table('proposal_follow_ups')->count())->toBe(0);
})->with([
    ['POST', '/dashboard/pengajuan/999/konfirmasi-kegiatan'], ['POST', '/dashboard/pengajuan/999/lpj'],
    ['POST', '/dashboard/pengajuan/999/review/999'], ['PUT', '/dashboard/pengajuan/999/review/999/draft'],
    ['PUT', '/dashboard/workflow/tindak-lanjut/999'],
]);

test('generic internal creation supports proposal LPJ snapshots and historical linked targets', function (string $kind) {
    $service = match ($kind) {
        'proposal' => $this->proposal,
        'lpj' => ServiceType::factory()->create(['form_profile' => 'LPJ']),
        'snapshot' => ServiceType::factory()->create(['proposal_v5_enabled' => true]),
        'linked' => ServiceType::factory()->create(),
    };
    if ($kind === 'linked') {
        DB::table('proposal_follow_ups')->insert(['proposal_id' => $this->legacy->id, 'lpj_service_type_id' => $service->id, 'deadline_days' => 7]);
    }
    if ($kind === 'lpj') {
        ServiceRequirement::factory()->for($service)->create(['allowed_extensions' => ['pdf'], 'max_size_mb' => 20]);
    }
    $before = Submission::count();
    $data = ['service_type_id' => $service->id, 'title' => 'Restored internal intake', 'intent' => 'draft'];
    $this->actingAs($this->student)->post(route('submissions.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $created = app(CreateSubmissionAction::class)->execute($service, $data, [], $this->student, false);
    expect($created->status)->toBe('DRAFT')->and(Submission::count())->toBe($before + 2)->and(Storage::disk('submissions')->allFiles())->toBe([]);
})->with(['proposal', 'lpj', 'snapshot', 'linked']);

test('historical proposal detail and private files are restored only to authorized actors', function () {
    $requirement = ServiceRequirement::factory()->for($this->proposal)->create();
    $file = SubmissionFile::factory()->create(['submission_id' => $this->legacy->id, 'service_requirement_id' => $requirement->id]);
    Storage::disk('submissions')->put($file->file_path, 'historical bytes');
    $before = $this->legacy->fresh()->getAttributes();
    $this->actingAs($this->student)->get(route('submissions.files.download', $file))->assertOk();
    $this->get(route('submissions.show', $this->legacy))->assertOk();
    $this->get(route('submissions.history', $this->legacy))->assertOk();
    $this->postJson(route('workflow.verify', $this->legacy), [])->assertForbidden();
    $this->postJson(route('submissions.submit', $this->legacy))->assertForbidden();
    $this->putJson(route('submissions.metadata', $this->legacy), ['title' => 'Changed'])->assertForbidden();
    $stranger = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($stranger)->get(route('submissions.show', $this->legacy))->assertForbidden();
    $this->get(route('submissions.files.download', $file))->assertForbidden();
    $this->postJson(route('submissions.comments.store', $this->legacy), ['visibility' => 'APPLICANT', 'body' => 'Forbidden'])->assertForbidden();
    expect($this->legacy->fresh()->getAttributes())->toBe($before)
        ->and($this->legacy->approvals()->count())->toBe(0)->and($this->legacy->comments()->count())->toBe(0)
        ->and(Storage::disk('submissions')->get($file->file_path))->toBe('historical bytes');
});
test('all four dashboards retain authorized internal operations and the student achievement overview', function (string $role) {
    $this->legacy->update(['submitted_at' => now()]);
    $service = ServiceType::factory()->create(['division_id' => $this->proposal->division_id]);
    $ordinary = Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id,
        'user_id' => $this->student->id, 'status' => 'SUBMITTED', 'submitted_at' => now(), 'title' => 'Ordinary active service']);
    $actor = $role === 'mahasiswa' ? $this->student : User::factory()->create(['division_id' => $service->division_id])->assignRole($role);
    $page = $this->actingAs($actor)->get(route('dashboard'))->assertOk()
        ->assertDontSee('Monitoring Proposal')->assertDontSee('Proposal & LPJ kegiatan');
    if ($role === 'mahasiswa') {
        $page->assertSee('Perjalanan Prestasimu')->assertSee('AKSES LAYANAN LPKA')->assertDontSee($ordinary->title);
        expect($page->viewData('studentDashboard')['stats']['total'])->toBe(0)
            ->and($this->student->submissions()->count())->toBe(2);
    } else {
        expect(collect($page->viewData('analytics')['cards'])->firstWhere('id', 'total')['value'])->toBe(2)
            ->and(array_column($page->viewData('analytics')['recent'], 'url'))->toBe([route('submissions.show', $ordinary), route('submissions.show', $this->legacy)]);
    }
})->with(['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka']);

test('restored internal notifications remain stored and visible to their recipient', function () {
    $service = ServiceType::factory()->create();
    $ordinary = Submission::factory()->create(['service_type_id' => $service->id, 'user_id' => $this->student->id]);
    $this->student->notify(new SubmissionWorkflowNotification('workflow_updated', $this->legacy->id, 'SUBMITTED', 'Retired notification'));
    $this->student->notify(new SubmissionWorkflowNotification('workflow_updated', $ordinary->id, 'SUBMITTED', 'Active notification'));
    $page = $this->actingAs($this->student)->get(route('notifications.index'))->assertOk()->assertSee('Active notification')->assertSee('Retired notification');
    expect($page->viewData('notifications')->total())->toBe(2)->and($this->student->notifications()->count())->toBe(2)
        ->and($this->student->activeNotifications()->whereNull('read_at')->count())->toBe(2);
});

test('catalogue preserves safe configured external URLs and never invents an internal proposal fallback', function () {
    $this->proposal->update(['external_url' => 'https://forms.example.org/proposal?source=lpka', 'submission_method' => 'EXTERNAL_LINK']);
    $before = $this->proposal->fresh()->getAttributes();
    $presentation = app(PublicServicePresentation::class)->describe($this->proposal);
    expect($presentation['href'])->toBe($this->proposal->external_url)->and($presentation['external'])->toBeTrue();
    $this->get(route('public.service', $this->proposal->slug))->assertOk()->assertSee($this->proposal->external_url)
        ->assertDontSee(route('submissions.create', ['service_type_id' => $this->proposal->id]), false);
    expect($this->proposal->fresh()->getAttributes())->toBe($before);
    $lpj = ServiceType::factory()->create(['form_profile' => 'LPJ']);
    $result = app(PublicServicePresentation::class)->describe($lpj);
    expect($result['href'])->toBeNull()->and($result['ready'])->toBeFalse();
    $this->get(route('public.service', $lpj->slug))->assertOk()->assertDontSee('Pengajuan internal layanan ini telah dihentikan.');
    $lpj->update(['submission_method' => 'EXTERNAL_LINK', 'external_url' => 'https://forms.example.org/lpj']);
    $this->get(route('public.service', $lpj->slug))->assertOk()->assertSee('https://forms.example.org/lpj');
    expect($lpj->fresh()->acceptsInternalSubmissions())->toBeFalse();
});

test('old proposal configuration cannot be reactivated through shared settings or setup', function () {
    $before = $this->proposal->fresh()->getAttributes();
    $this->actingAs($this->admin)->postJson(route('submission-settings.store'), ['operation' => 'proposal',
        'service_type_id' => $this->proposal->id, 'enabled' => true, 'direct' => true, 'division' => true])->assertUnprocessable();
    $this->get('/dashboard/layanan/profil/lpj/buat')->assertRedirect(route('services.index'));
    $this->post('/dashboard/layanan/profil/lpj', [])->assertGone();
    expect($this->proposal->fresh()->getAttributes())->toBe($before);
});

<?php

use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('submissions');
    $this->admin = User::factory()->create()->assignRole('super_admin');
    $this->head = User::factory()->create()->assignRole('kepala_lpka');
    $this->student = User::factory()->create()->assignRole('mahasiswa');
    $this->service = ServiceType::factory()->create(['name' => 'Surat pilihan', 'collect_letter_type' => true]);
    $this->adminStep = ServiceWorkflowStep::factory()->for($this->service)->create(['role_key' => 'super_admin', 'step_order' => 1]);
    $this->headStep = ServiceWorkflowStep::factory()->for($this->service)->create(['role_key' => 'kepala_lpka', 'step_order' => 2]);
});

function workspaceLetter(ServiceType $service, User $student, array $extra = []): Submission
{
    return Submission::factory()->create(array_replace(['service_type_id' => $service->id, 'division_id' => $service->division_id,
        'user_id' => $student->id, 'status' => 'SUBMITTED', 'submitted_at' => '2026-10-25 10:00:00',
        'requires_letter_type' => true, 'letter_type' => 'UNDANGAN'], $extra));
}

test('persuratan opens student letters by default and keeps the incoming tab separate', function () {
    $new = workspaceLetter($this->service, $this->student, ['title' => 'Surat undangan baru']);
    $old = workspaceLetter($this->service, $this->student, ['title' => 'Surat lama tetap ada', 'requires_letter_type' => false, 'letter_type' => null]);
    workspaceLetter($this->service, $this->student, ['title' => 'Draf jangan tampil', 'status' => 'DRAFT']);
    $other = ServiceType::factory()->create();
    Submission::factory()->for($other, 'serviceType')->create(['title' => 'Bukan surat']);
    $response = $this->actingAs($this->head)->get(route('correspondence.index'))->assertOk()->assertSee('Pengajuan Surat')->assertSee('Surat Masuk &amp; Disposisi', false)
        ->assertSee($new->title)->assertSee($old->title)->assertDontSee('Draf jangan tampil')->assertDontSee('Bukan surat')
        ->assertSee(route('submissions.show', $new), false)->assertDontSee(route('services.edit', $this->service), false)->assertHeader('Cache-Control', 'no-store, private');
    expect($response->viewData('tab'))->toBe('requests')->and($response->viewData('submissions')->total())->toBe(2);
    $this->get(route('correspondence.index', ['tab' => 'incoming']))->assertOk()->assertViewHas('tab', 'incoming')->assertDontSee($new->title)->assertSee('Daftar surat masuk');
    $this->actingAs($this->admin)->get(route('correspondence.index'))->assertOk()->assertSee(route('services.edit', $this->service), false)->assertSee('Atur layanan Surat pilihan');
});

test('letter workspace respects division and confidential access before applying filters', function (string $role) {
    $own = workspaceLetter($this->service, $this->student, ['title' => 'Surat bagian sendiri']);
    $otherService = ServiceType::factory()->create(['collect_letter_type' => true]);
    $foreign = workspaceLetter($otherService, $this->student, ['title' => 'Surat bagian lain']);
    $secret = workspaceLetter($this->service, $this->student, ['title' => 'Surat rahasia', 'is_confidential' => true]);
    $actor = User::factory()->create(['division_id' => $this->service->division_id])->assignRole($role);
    $response = $this->actingAs($actor)->get(route('correspondence.index'))->assertOk()->assertSee($own->title);
    if ($role === 'kepala_bagian') {
        $response->assertDontSee($foreign->title)->assertSee($secret->title);
        $this->get(route('correspondence.index', ['q' => $foreign->tracking_code]))->assertViewHas('submissions', fn ($rows) => $rows->total() === 0);
    } else {
        $response->assertSee($foreign->title)->assertDontSee($secret->title);
        $this->get(route('correspondence.index', ['q' => $secret->tracking_code]))->assertViewHas('submissions', fn ($rows) => $rows->total() === 0);
    }
})->with(['super_admin', 'kepala_bagian', 'kepala_lpka']);

test('all letters remain visible after forwarding while waiting for me follows the actual step', function () {
    $waitingAdmin = workspaceLetter($this->service, $this->student, ['title' => 'Menunggu Admin', 'current_workflow_step_id' => $this->adminStep->id]);
    $waitingHead = workspaceLetter($this->service, $this->student, ['title' => 'Menunggu Kepala', 'status' => 'IN_REVIEW', 'current_workflow_step_id' => $this->headStep->id]);
    $done = workspaceLetter($this->service, $this->student, ['title' => 'Surat selesai', 'status' => 'COMPLETED']);
    $this->actingAs($this->head)->get(route('correspondence.index'))->assertOk()->assertSee($waitingAdmin->title)->assertSee($waitingHead->title)->assertSee($done->title);
    $this->get(route('correspondence.index', ['scope' => 'queue']))->assertOk()->assertSee($waitingHead->title)->assertDontSee($waitingAdmin->title)->assertDontSee($done->title);
    $this->actingAs($this->admin)->get(route('correspondence.index', ['scope' => 'queue']))->assertOk()->assertSee($waitingAdmin->title)->assertDontSee($waitingHead->title);
});

test('type status date search pagination and tab reset work without leaking hidden data', function () {
    for ($i = 0; $i < 22; $i++) {
        workspaceLetter($this->service, $this->student, ['title' => 'Undangan '.$i]);
    }
    workspaceLetter($this->service, $this->student, ['title' => 'Pemberitahuan selesai', 'letter_type' => 'PEMBERITAHUAN', 'status' => 'COMPLETED', 'submitted_at' => '2026-10-24 10:00:00']);
    $this->actingAs($this->head)->get(route('correspondence.index', ['letter_type' => 'UNDANGAN']))->assertOk()
        ->assertViewHas('submissions', fn ($rows) => $rows->total() === 22 && $rows->count() === 20 && str_contains($rows->url(2), 'letter_type=UNDANGAN'));
    $this->get(route('correspondence.index', ['letter_type' => 'UNDANGAN', 'page' => 2]))->assertViewHas('submissions', fn ($rows) => $rows->count() === 2);
    $this->get(route('correspondence.index', ['status' => 'COMPLETED', 'letter_type' => 'PEMBERITAHUAN']))->assertSee('Pemberitahuan selesai')->assertViewHas('submissions', fn ($rows) => $rows->total() === 1);
    $this->get(route('correspondence.index', ['from' => '2026-10-25', 'to' => '2026-10-25']))->assertViewHas('submissions', fn ($rows) => $rows->total() === 22);
    $this->get(route('correspondence.index', ['q' => '%']))->assertViewHas('submissions', fn ($rows) => $rows->total() === 0);
    $this->get(route('correspondence.index', ['q' => $this->student->name]))->assertViewHas('submissions', fn ($rows) => $rows->total() === 23);
    $page = $this->get(route('correspondence.index', ['letter_type' => 'UNDANGAN', 'page' => 2]))->assertOk();
    $html = new DOMDocument;
    $html->loadHTML($page->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($html);
    $incoming = $xpath->query('//nav[@aria-label="Jenis persuratan"]/a')->item(1);
    expect($incoming->getAttribute('href'))->toBe(route('correspondence.index', ['tab' => 'incoming']));
});

test('historic typed letters remain listed after their service picker is disabled', function () {
    $submission = workspaceLetter($this->service, $this->student, ['title' => 'Riwayat jenis surat']);
    $this->service->update(['collect_letter_type' => false]);
    $this->actingAs($this->head)->get(route('correspondence.index'))->assertOk()->assertSee($submission->title);
});

test('students guests and revoked capabilities cannot enter the internal correspondence workspace', function () {
    $this->get(route('correspondence.index'))->assertRedirect(route('login'));
    $this->actingAs($this->student)->get(route('correspondence.index'))->assertForbidden();
    $this->student->assignRole('kepala_lpka');
    $this->actingAs($this->student->fresh())->get(route('correspondence.index'))->assertForbidden();
    $this->head->roles->first()->revokePermissionTo('approve-head-submission');
    $this->actingAs($this->head->fresh())->get(route('correspondence.index'))->assertForbidden();
});

test('invalid workspace filters are rejected', function (array $filters, string $field) {
    $this->actingAs($this->head)->getJson(route('correspondence.index', $filters))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([[['tab' => 'unknown'], 'tab'], [['scope' => 'other'], 'scope'], [['letter_type' => 'invalid'], 'letter_type']]);

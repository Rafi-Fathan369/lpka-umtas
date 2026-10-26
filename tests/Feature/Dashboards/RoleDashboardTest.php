<?php

use App\Models\Division;
use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionWorkflowNotification;
use App\Services\Submissions\SubmissionAccessQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

function dashboardUser(string $role, ?Division $division = null): User
{
    return User::factory()->create(['division_id' => $division?->id])->assignRole($role);
}

function dashboardSubmission(ServiceType $service, string $status = 'SUBMITTED', ?User $student = null, ?ServiceWorkflowStep $step = null): Submission
{
    return Submission::factory()->create([
        'service_type_id' => $service->id, 'division_id' => $service->division_id,
        'user_id' => $student?->id, 'status' => $status,
        'submitted_at' => $status === 'DRAFT' ? null : now(), 'current_workflow_step_id' => $step?->id,
    ]);
}

function dashboardStep(ServiceType $service, string $role, int $order = 1): ServiceWorkflowStep
{
    return $service->workflowSteps()->create(['role_key' => $role, 'step_order' => $order, 'name' => 'Tahap '.$order, 'is_required' => true]);
}

function dashboardMetricData($response): array
{
    $data = $response->viewData('analytics');
    $totals = $data['totals'];

    return ['total' => array_sum($totals), 'submitted' => $totals['SUBMITTED'] ?? 0,
        'in_review' => ($totals['IN_REVIEW'] ?? 0) + ($totals['REVISED'] ?? 0),
        'revision_required' => $totals['REVISION_REQUIRED'] ?? 0, 'completed' => $totals['COMPLETED'] ?? 0,
        'rejected' => $totals['REJECTED'] ?? 0, 'queue' => collect($data['cards'])->firstWhere('id', 'queue')['value']];
}

test('mahasiswa overview retires submission UI without deleting historical records or notifications', function () {
    $student = dashboardUser('mahasiswa');
    $other = dashboardUser('mahasiswa');
    $service = ServiceType::factory()->create();
    $own = dashboardSubmission($service, 'SUBMITTED', $student);
    dashboardSubmission($service, 'DRAFT', $student);
    dashboardSubmission($service, 'REVISION_REQUIRED', $student);
    dashboardSubmission($service, 'COMPLETED', $student);
    $foreign = dashboardSubmission($service, 'IN_REVIEW', $other);
    $foreign->update(['title' => 'Rahasia mahasiswa lain']);
    $own->comments()->create(['visibility' => 'INTERNAL', 'body' => 'Catatan internal yang dilarang']);
    $student->notify(new SubmissionWorkflowNotification('submitted', $own->id, 'SUBMITTED', 'Notifikasi milik sendiri'));
    $other->notify(new SubmissionWorkflowNotification('submitted', $foreign->id, 'SUBMITTED', 'Notifikasi pengguna lain'));
    // Historical reviewer notifications must not expand a student's current ownership scope.
    $student->notify(new SubmissionWorkflowNotification('review', $foreign->id, 'IN_REVIEW', 'Notifikasi lama di luar akses'));

    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()
        ->assertSee('Dashboard Mahasiswa')->assertSee('Perjalanan Prestasimu')->assertDontSee('Buat Pengajuan')->assertSee('Pengajuan Saya')
        ->assertDontSee('Rahasia mahasiswa lain')->assertDontSee('Catatan internal yang dilarang')
        ->assertDontSee('Notifikasi pengguna lain')->assertDontSee('Notifikasi lama di luar akses');
    expect($response->viewData('studentDashboard')['stats'])->toMatchArray(['total' => 0, 'pending' => 0, 'verified' => 0])
        ->and($student->submissions()->count())->toBe(4)
        ->and($student->notifications()->count())->toBe(2);
    $this->get(route('submissions.show', $foreign))->assertForbidden();
    $response->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('super admin sees institution totals including guests and non identifying confidential counts', function () {
    $admin = dashboardUser('super_admin');
    $one = ServiceType::factory()->create();
    $two = ServiceType::factory()->create();
    $confidential = ServiceType::factory()->create(['is_confidential' => true]);
    $adminStep = dashboardStep($one, 'super_admin');
    dashboardSubmission($one, 'SUBMITTED', null, $adminStep);
    dashboardSubmission($two, 'IN_REVIEW');
    dashboardSubmission($two, 'REVISION_REQUIRED');
    dashboardSubmission($two, 'COMPLETED');
    dashboardSubmission($two, 'REJECTED');
    dashboardSubmission($two, 'DRAFT');
    $secret = dashboardSubmission($confidential, 'SUBMITTED');
    $secret->update(['title' => 'Judul konseling rahasia', 'description' => 'Isi rahasia', 'guest_name' => 'Pemohon rahasia']);
    $secret->histories()->create(['action' => 'SUBMITTED', 'notes' => 'Catatan rahasia']);

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Dashboard Super Admin')
        ->assertDontSee('Judul konseling rahasia')->assertDontSee('Isi rahasia')->assertDontSee('Pemohon rahasia')
        ->assertDontSee($secret->tracking_code)->assertDontSee('Catatan rahasia');
    expect(dashboardMetricData($response))->toMatchArray(['total' => 6, 'submitted' => 2, 'in_review' => 1, 'revision_required' => 1, 'completed' => 1, 'rejected' => 1, 'queue' => 1])
        ->and($response->viewData('analytics')['recent'])->toHaveCount(4)
        ->and($response->viewData('analytics')['actions'])->toHaveCount(1);
});

test('institution dashboards protect snapshot confidentiality and current service confidentiality', function (string $role) {
    $user = dashboardUser($role);
    $normalService = ServiceType::factory()->create();
    $secretSnapshot = dashboardSubmission($normalService);
    $secretSnapshot->update(['is_confidential' => true, 'title' => 'Rahasia dari snapshot']);
    $secretCurrent = dashboardSubmission($normalService);
    $secretCurrent->update(['title' => 'Rahasia dari konfigurasi']);
    $normalService->update(['is_confidential' => true]);
    foreach ([$secretSnapshot, $secretCurrent] as $submission) {
        $submission->histories()->create(['action' => 'APPROVED']);
    }

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertDontSee('Rahasia dari snapshot')->assertDontSee('Rahasia dari konfigurasi')
        ->assertDontSee($secretSnapshot->tracking_code)->assertDontSee($secretCurrent->tracking_code);
    expect(dashboardMetricData($response)['total'])->toBe(2)
        ->and($response->viewData('analytics')['recent'])->toBe([])
        ->and($response->viewData('analytics')['actions'])->toBe([]);
    $this->get(route('submissions.show', $secretSnapshot))->assertForbidden();
    $this->get(route('submissions.show', $secretCurrent))->assertForbidden();
})->with(['super_admin', 'kepala_lpka']);

test('kepala bagian dashboard never leaves its division even with filters or extra permissions', function () {
    $division = Division::factory()->create();
    $otherDivision = Division::factory()->create(['name' => 'Bagian di luar akses']);
    $head = dashboardUser('kepala_bagian', $division);
    $head->givePermissionTo('view-system-report');
    $ownService = ServiceType::factory()->create(['division_id' => $division->id, 'is_confidential' => true]);
    $foreignService = ServiceType::factory()->create(['division_id' => $otherDivision->id, 'name' => 'Layanan di luar akses']);
    $ownStep = dashboardStep($ownService, 'kepala_bagian');
    $foreignStep = dashboardStep($foreignService, 'kepala_bagian');
    $own = dashboardSubmission($ownService, 'SUBMITTED', null, $ownStep);
    dashboardSubmission($ownService, 'REVISION_REQUIRED');
    dashboardSubmission($ownService, 'COMPLETED');
    dashboardSubmission($ownService, 'REJECTED');
    $foreign = dashboardSubmission($foreignService, 'SUBMITTED', null, $foreignStep);
    $foreign->update(['title' => 'Pengajuan bagian lain']);
    $foreign->histories()->create(['action' => 'SUBMITTED']);
    $own->histories()->create(['action' => 'SUBMITTED']);

    $this->actingAs($head)->get(route('dashboard', ['division_id' => $otherDivision->id]))->assertSessionHasErrors('division_id');
    $response = $this->get(route('dashboard'))->assertOk()
        ->assertSee($own->title)->assertDontSee('Bagian di luar akses')->assertDontSee('Layanan di luar akses')->assertDontSee('Pengajuan bagian lain');
    expect(dashboardMetricData($response))->toMatchArray(['total' => 4, 'queue' => 1, 'revision_required' => 1, 'completed' => 1, 'rejected' => 1])
        ->and($response->viewData('analytics')['recent'])->toHaveCount(4);
    $this->get(route('dashboard', ['service_type_id' => $foreignService->id]))->assertViewHas('analytics', fn ($data) => $data['recent'] === []);
    $this->get(route('submissions.show', $foreign))->assertForbidden();
});

test('division aggregates preserve submission ownership when a service is reassigned', function () {
    $division = Division::factory()->create();
    $head = dashboardUser('kepala_bagian', $division);
    $service = ServiceType::factory()->create(['division_id' => $division->id]);
    $submission = dashboardSubmission($service);
    $service->update(['division_id' => Division::factory()->create()->id]);

    $response = $this->actingAs($head)->get(route('dashboard'))->assertOk()->assertSee($submission->title);
    expect(dashboardMetricData($response)['total'])->toBe(1)
        ->and($response->viewData('analytics')['recent'])->toHaveCount(1);
});

test('kepala lpka pending approvals count only the active configured kepala lpka step', function () {
    $head = dashboardUser('kepala_lpka');
    $service = ServiceType::factory()->create();
    $divisionStep = dashboardStep($service, 'kepala_bagian');
    $lpkaStep = dashboardStep($service, 'kepala_lpka', 2);
    $pending = dashboardSubmission($service, 'IN_REVIEW', null, $lpkaStep);
    dashboardSubmission($service, 'REVISED', null, $lpkaStep);
    dashboardSubmission($service, 'IN_REVIEW', null, $divisionStep);
    dashboardSubmission($service, 'REVISION_REQUIRED', null, $lpkaStep);
    dashboardSubmission($service, 'COMPLETED');
    $headOnlyService = ServiceType::factory()->create();
    dashboardSubmission($headOnlyService, 'IN_REVIEW', null, dashboardStep($headOnlyService, 'kepala_bagian'));

    $response = $this->actingAs($head)->get(route('dashboard'))->assertOk()->assertSee('Menunggu keputusan');
    expect(dashboardMetricData($response))->toMatchArray(['total' => 6, 'queue' => 2, 'in_review' => 4, 'revision_required' => 1, 'completed' => 1])
        ->and($response->viewData('analytics')['actions'])->toHaveCount(2)
        ->and(array_column($response->viewData('analytics')['actions'], 'url'))->toContain(route('submissions.show', $pending));
    $this->get(route('workflow.queue'))->assertViewHas('submissions', fn ($rows) => $rows->total() === 2);
});

test('recent analytic records are authorized and exclude history notes and confidential identities', function () {
    $admin = dashboardUser('super_admin');
    $public = dashboardSubmission(ServiceType::factory()->create());
    $public->histories()->create(['action' => 'APPROVED', 'notes' => 'Note tidak untuk dashboard']);
    $confidential = dashboardSubmission(ServiceType::factory()->create(['is_confidential' => true]));
    $confidential->update(['title' => 'Identitas sensitif']);
    $confidential->histories()->create(['action' => 'APPROVED']);

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee($public->title)
        ->assertDontSee('Identitas sensitif')->assertDontSee('Note tidak untuk dashboard');
    expect($response->viewData('analytics')['recent'])->toHaveCount(1);
});

test('kepala lpka monthly trend has six filled months and uses submitted dates', function () {
    $this->travelTo(now()->setDate(2026, 10, 7));
    $head = dashboardUser('kepala_lpka');
    $service = ServiceType::factory()->create();
    dashboardSubmission($service)->update(['submitted_at' => '2026-05-10 12:00:00']);
    dashboardSubmission($service)->update(['submitted_at' => '2026-10-01 12:00:00']);
    dashboardSubmission(ServiceType::factory()->create(['is_confidential' => true]))->update(['submitted_at' => '2026-10-02 12:00:00']);
    dashboardSubmission($service)->update(['submitted_at' => '2026-04-30 12:00:00']);

    $response = $this->actingAs($head)->get(route('dashboard'))->assertOk()->assertSee('Tren pengajuan bulanan');
    expect($response->viewData('analytics')['charts'][0]['series'][0]['values'])->toBe([1, 0, 0, 0, 0, 2]);
});

test('legacy dashboard parameters cannot reintroduce submission rows or alter achievement totals', function () {
    $student = dashboardUser('mahasiswa');
    $service = ServiceType::factory()->create();
    for ($index = 0; $index < 12; $index++) {
        dashboardSubmission($service, 'SUBMITTED', $student);
    }
    dashboardSubmission($service, 'COMPLETED', $student);
    dashboardSubmission($service, 'SUBMITTED', dashboardUser('mahasiswa'));

    $response = $this->actingAs($student)->get(route('dashboard', ['submissions_page' => 2, 'status' => 'SUBMITTED']))->assertOk();
    expect($response->viewData('studentDashboard')['stats']['total'])->toBe(0)
        ->and($student->submissions()->count())->toBe(13);
    $this->get(route('dashboard', ['status' => 'COMPLETED']))->assertViewHas('studentDashboard', fn ($data) => $data['stats']['total'] === 0)->assertDontSee('Pengajuan terbaru');
    $this->get(route('dashboard', ['status' => 'UNKNOWN']))->assertSessionHasErrors('status');
    $this->get(route('dashboard', ['submissions_page' => -1]))->assertSessionHasErrors('submissions_page');
});

test('users without a role or submission permission cannot access role dashboards', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertForbidden();
    $student = dashboardUser('mahasiswa');
    $student->roles()->firstOrFail()->revokePermissionTo('view-submission');
    $this->actingAs($student)->get(route('dashboard'))->assertForbidden();
});

test('mixed roles cannot expand a division head or mahasiswa dashboard scope', function () {
    $head = dashboardUser('kepala_bagian', Division::factory()->create())->assignRole('super_admin');
    $outside = dashboardSubmission(ServiceType::factory()->create());
    $response = $this->actingAs($head)->get(route('dashboard'))->assertOk()->assertDontSee($outside->title);
    expect($response->viewData('role'))->toBe('kepala_bagian')->and(dashboardMetricData($response)['total'])->toBe(0);
    $student = dashboardUser('mahasiswa')->assignRole('super_admin');
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertDontSee($outside->title);
    expect($response->viewData('role'))->toBe('mahasiswa')->and($response->viewData('studentDashboard')['available'])->toBeFalse();
});

test('shared visibility and workflow queries match resource policies', function () {
    $division = Division::factory()->create();
    $student = dashboardUser('mahasiswa');
    $service = ServiceType::factory()->create(['division_id' => $division->id]);
    $confidential = ServiceType::factory()->create(['division_id' => $division->id, 'is_confidential' => true]);
    $records = [dashboardSubmission($service, 'SUBMITTED', $student, dashboardStep($service, 'super_admin')),
        dashboardSubmission($confidential, 'SUBMITTED', $student, dashboardStep($confidential, 'kepala_bagian')),
        dashboardSubmission(ServiceType::factory()->create())];
    foreach ([$student, dashboardUser('super_admin'), dashboardUser('kepala_bagian', $division), dashboardUser('kepala_lpka')] as $user) {
        $access = app(SubmissionAccessQuery::class);
        foreach ($records as $record) {
            expect($access->visibleTo($user)->whereKey($record->id)->exists())->toBe(Gate::forUser($user)->allows('view', $record))
                ->and($access->workflowQueue($user)->whereKey($record->id)->exists())->toBe(Gate::forUser($user)->allows('actOnCurrentStep', $record));
        }
    }
});

test('recent lists eager load their related data without growing queries per row', function () {
    $student = dashboardUser('super_admin');
    $service = ServiceType::factory()->create();
    dashboardSubmission($service, 'SUBMITTED', $student);
    $this->actingAs($student)->get(route('dashboard'))->assertOk();
    DB::enableQueryLog();
    $this->get(route('dashboard'))->assertOk();
    $one = count(DB::getQueryLog());
    DB::disableQueryLog();
    for ($index = 0; $index < 7; $index++) {
        dashboardSubmission($service, 'SUBMITTED', $student);
    }
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('dashboard'))->assertOk();
    $many = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($many)->toBeLessThanOrEqual($one + 1);
});

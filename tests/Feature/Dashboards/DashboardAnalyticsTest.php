<?php

use App\Actions\InternalTasks\CreateInternalTaskAction;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementScore;
use App\Models\Division;
use App\Models\LetterDetail;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-24 10:00', 'Asia/Jakarta'));
});

function analyticsRow(ServiceType $service, string $status = 'SUBMITTED', string $at = '2026-10-10 05:00:00', array $extra = []): Submission
{
    return Submission::factory()->create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'status' => $status, 'submitted_at' => $at, ...$extra]);
}

function analyticsCard(array $data, string $id): mixed
{
    return collect($data['cards'])->firstWhere('id', $id)['value'];
}

function analyticsChart(array $data, string $id): array
{
    return collect($data['charts'])->firstWhere('id', $id);
}

test('analytics HTML and JSON share six real metrics and accessible chart data for each operational role', function (string $role) {
    $division = Division::factory()->create();
    $actor = User::factory()->create(['division_id' => $role === 'kepala_bagian' ? $division->id : null])->assignRole($role);
    $service = ServiceType::factory()->create(['division_id' => $division->id]);
    analyticsRow($service);
    analyticsRow($service, 'COMPLETED', extra: ['completed_at' => '2026-10-12 05:00:00']);
    analyticsRow($service, 'DRAFT');
    $html = $this->actingAs($actor)->get(route('dashboard'))->assertOk()->assertSee('data-analytics-dashboard', false)->assertSee('Lihat data grafik');
    $data = $this->getJson(route('dashboard'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->json();
    expect($data['cards'])->toHaveCount(6)->and(analyticsCard($data, 'total'))->toBe(2)
        ->and(analyticsCard($data, 'completed'))->toBe(1)
        ->and($data['charts'])->toBe($html->viewData('analytics')['charts']);
    expect(array_sum(analyticsChart($data, 'submissions')['series'][0]['values']))->toBe(2);
    if ($role === 'kepala_bagian') {
        expect(analyticsCard($data, 'duration'))->toBe('2,0 hari');
    }
    if ($role === 'kepala_lpka') {
        expect(analyticsCard($data, 'rate'))->toBe('50,0%');
    }
})->with(['super_admin', 'kepala_bagian', 'kepala_lpka']);

test('calendar boundaries and monthly buckets use WIB on both supported databases', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    foreach (['2026-05-31 16:59:59', '2026-05-31 17:00:00', '2026-06-30 16:59:59', '2026-06-30 17:00:00'] as $date) {
        analyticsRow($service, at: $date);
    }
    $data = $this->actingAs($admin)->getJson(route('dashboard', ['period' => 'custom', 'date_from' => '2026-06-01', 'date_to' => '2026-06-30']))->assertOk()->json();
    expect(analyticsCard($data, 'total'))->toBe(2)->and(analyticsChart($data, 'submissions')['series'][0]['values'])->toBe([2]);
});

test('all submission charts cards and action rows share service division status and date filters', function () {
    $admin = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    $step = $service->workflowSteps()->create(['name' => 'Verifikasi', 'role_key' => 'super_admin', 'step_order' => 1, 'is_required' => true]);
    $own = analyticsRow($service, extra: ['current_workflow_step_id' => $step->id]);
    analyticsRow($service, 'REVISION_REQUIRED');
    analyticsRow($service, at: '2026-01-01 01:00:00');
    analyticsRow(ServiceType::factory()->create());
    $data = $this->actingAs($admin)->getJson(route('dashboard', ['period' => 'month', 'year' => 2026, 'month' => 10, 'division_id' => $service->division_id, 'service_type_id' => $service->id, 'status' => 'SUBMITTED']))->assertOk()->json();
    expect(analyticsCard($data, 'total'))->toBe(1)->and(analyticsCard($data, 'queue'))->toBe(1)
        ->and($data['actions'][0]['url'])->toBe(route('submissions.show', $own))
        ->and(analyticsChart($data, 'statuses')['series'][0]['values'])->toBe([1]);
});

test('division scopes cannot be widened with foreign services divisions or additional roles', function () {
    $own = Division::factory()->create();
    $foreign = Division::factory()->create();
    $actor = User::factory()->create(['division_id' => $own->id])->assignRole(['kepala_bagian', 'super_admin']);
    $service = ServiceType::factory()->create(['division_id' => $foreign->id]);
    analyticsRow($service, extra: ['title' => 'Privat luar bagian']);
    $this->actingAs($actor)->getJson(route('dashboard', ['division_id' => $foreign->id]))->assertUnprocessable()->assertJsonValidationErrors('division_id');
    $data = $this->getJson(route('dashboard', ['service_type_id' => $service->id]))->assertOk()->assertDontSee('Privat luar bagian')->json();
    expect(analyticsCard($data, 'total'))->toBe(0)->and($data['options']['divisions'])->toHaveCount(1)
        ->and($data['options']['divisions'][0]['id'])->toBe($own->id)->and($data['achievements'])->toBeNull();
});

test('confidential broad counts never disclose identities or confidential named service slices', function (string $role) {
    $actor = User::factory()->create()->assignRole($role);
    $service = ServiceType::factory()->create();
    $secret = analyticsRow($service, extra: ['is_confidential' => true, 'title' => 'Judul rahasia', 'guest_email' => 'private@example.test']);
    $secret->comments()->create(['visibility' => 'INTERNAL', 'body' => 'Catatan internal rahasia']);
    $current = ServiceType::factory()->create(['name' => 'Layanan rahasia', 'is_confidential' => true]);
    analyticsRow($current);
    $data = $this->actingAs($actor)->getJson(route('dashboard'))->assertOk()->assertDontSee('Judul rahasia')->assertDontSee('private@example.test')->assertDontSee('Catatan internal rahasia')->assertDontSee($secret->tracking_code)->assertDontSee('Layanan rahasia')->json();
    expect(analyticsCard($data, 'total'))->toBe(2);
    $slice = $this->getJson(route('dashboard', ['service_type_id' => $service->id]))->assertOk()->json();
    expect(analyticsCard($slice, 'total'))->toBe(0)->and($slice['actions'])->toBe([])->and($slice['recent'])->toBe([]);
})->with(['super_admin', 'kepala_lpka']);

test('own division confidential services remain authorized and use historical submission division', function () {
    $own = Division::factory()->create();
    $actor = User::factory()->create(['division_id' => $own->id])->assignRole('kepala_bagian');
    $service = ServiceType::factory()->create(['division_id' => $own->id, 'is_confidential' => true]);
    $record = analyticsRow($service);
    $service->update(['division_id' => Division::factory()->create()->id]);
    $data = $this->actingAs($actor)->getJson(route('dashboard'))->assertOk()->json();
    expect(analyticsCard($data, 'total'))->toBe(1)->and($data['recent'][0]['url'])->toBe(route('submissions.show', $record));
});

test('academic year and verification filters preserve official points and historical rankings', function () {
    $this->seed(AchievementOptionSeeder::class);
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $policy = app(AchievementSettings::class)->execute($admin, 'policy', ['name' => 'Aturan resmi', 'effective_on' => '2024-01-01', 'group_method' => 'FULL', 'rules' => app(AchievementScoring::class)->proposedRules(), 'reason' => 'Uji', 'confirmed' => 1]);
    app(AchievementSettings::class)->execute($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision, 'confirmed' => 1, 'reason' => 'Disetujui']);
    $period = AchievementAcademicYear::create(['name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'is_active' => true, 'policy_id' => $policy->id]);
    $old = AchievementAcademicYear::create(['name' => '2023/2024', 'starts_on' => '2023-07-01', 'ends_on' => '2024-06-30', 'is_active' => false]);
    $verified = achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-10-10']);
    achievementTransition($verified, $admin, 'verify');
    achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-11-10']);
    achievementSave($student, [...achievementPayload($student), 'activity_date' => '2023-11-10', 'year' => 2023]);
    $data = $this->actingAs($admin)->getJson(route('dashboard', ['academic_year_id' => $period->id, 'achievement_status' => 'PENDING', 'page' => 99]))->assertOk()->json();
    expect($data['achievements'])->toMatchArray(['total' => 1, 'verified' => 0, 'pending' => 1])
        ->and($data['achievements']['ranking'])->toBe(app(AchievementLeaderboard::class)->dashboardTop($admin, $period))
        ->and($data['achievements']['ranking'][0]['points_cents'])->toBe(30000)
        ->and(analyticsChart($data, 'achievement-trend')['series'][0]['values'])->toContain(1);
    $earlier = $this->getJson(route('dashboard', ['academic_year_id' => $old->id]))->assertOk()->json();
    expect($earlier['achievements']['total'])->toBe(1)->and($earlier['achievements']['ranking'])->toBe([]);
});

test('only authorized PMB heads receive achievement analytics and pending verification actions', function (string $code, bool $allowed) {
    $this->seed(AchievementOptionSeeder::class);
    $period = AchievementAcademicYear::create(['name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'is_active' => true]);
    $student = achievementActor('mahasiswa');
    $record = achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-10-10']);
    $actor = achievementActor('kepala_bagian', $code);
    $data = $this->actingAs($actor)->getJson(route('dashboard', ['academic_year_id' => $period->id]))->assertOk()->json();
    expect($data['achievements'] !== null)->toBe($allowed);
    if ($allowed) {
        expect($data['achievements']['total'])->toBe(1)->and(array_column($data['actions'], 'url'))->toContain(route('achievements.show', $record));
    } else {
        expect($data['options']['academicYears'])->toBe([])->and($data['actions'])->toBe([]);
    }
})->with([['PMB', true], ['KWI', false], ['KAL', false]]);

test('task actions respect exact issuer and assignee and omit unrelated dimension filters', function () {
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $otherHead = User::factory()->create()->assignRole('kepala_lpka');
    $admin = User::factory()->create()->assignRole('super_admin');
    $otherAdmin = User::factory()->create()->assignRole('super_admin');
    $task = app(CreateInternalTaskAction::class)->execute($head, ['title' => 'Instruksi hanya penerima', 'instructions' => 'Rahasia tugas', 'destination_office' => 'Internal', 'assigned_to' => $admin->id]);
    foreach ([$head, $admin] as $actor) {
        $data = $this->actingAs($actor)->getJson(route('dashboard'))->assertOk()->assertDontSee('Rahasia tugas')->json();
        expect(array_column($data['actions'], 'url'))->toContain(route('internal-tasks.show', $task));
    }
    foreach ([$otherHead, $otherAdmin] as $actor) {
        $this->actingAs($actor)->getJson(route('dashboard'))->assertOk()->assertDontSee('Instruksi hanya penerima');
    }
    $data = $this->actingAs($admin)->getJson(route('dashboard', ['status' => 'SUBMITTED']))->assertOk()->json();
    expect($data['actions'])->toBe([]);
});

test('letter overview counts only current authorized dispositions and never private notes', function () {
    $head = User::factory()->create()->assignRole('kepala_lpka');
    $other = User::factory()->create()->assignRole('kepala_lpka');
    $service = ServiceType::factory()->create(['form_profile' => 'CORRESPONDENCE', 'allow_guest' => true]);
    foreach ([$head, $other] as $recipient) {
        $root = analyticsRow($service, 'IN_REVIEW', extra: ['form_profile' => 'CORRESPONDENCE', 'title' => $recipient->is($head) ? 'Surat berwenang' : 'Surat bukan penerima']);
        $letter = LetterDetail::create(['submission_id' => $root->id, 'sender_origin' => 'INSTANSI_LUAR', 'organization_name' => 'Instansi', 'tracking_secret_hash' => hash('sha256', 'secret'), 'assigned_division_id' => null]);
        $letter->dispositions()->create(['issued_by' => $other->id, 'recipient_id' => $recipient->id, 'recipient_role' => 'kepala_lpka', 'division_id' => null, 'note' => 'Catatan disposisi privat', 'is_active' => true]);
    }
    $data = $this->actingAs($head)->getJson(route('dashboard'))->assertOk()->assertDontSee('Surat bukan penerima')->assertDontSee('Catatan disposisi privat')->json();
    expect(analyticsCard($data, 'letters'))->toBe(1)->and(analyticsChart($data, 'letters')['series'][0]['values'])->toBe([0, 1, 0]);
    $assigned = LetterDetail::whereHas('currentDisposition', fn ($q) => $q->where('recipient_id', $head->id))->firstOrFail();
    $assigned->currentDisposition->update(['handled_at' => now()]);
    $handled = $this->getJson(route('dashboard'))->assertOk()->json();
    expect(analyticsCard($handled, 'letters'))->toBe(0)->and($handled['actions'])->toBe([])
        ->and(analyticsChart($handled, 'letters')['series'][0]['values'])->toBe([0, 0, 1]);
});

test('dashboard filters reject invalid dates range statuses and foreign keys', function (array $filter, string $field) {
    $actor = User::factory()->create()->assignRole('super_admin');
    $this->actingAs($actor)->getJson(route('dashboard', $filter))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['period' => 'custom'], 'date_from'], [['period' => 'custom', 'date_from' => '2026-10-20', 'date_to' => '2026-10-01'], 'date_to'],
    [['period' => 'custom', 'date_from' => '2020-01-01', 'date_to' => '2026-10-01'], 'date_to'], [['month' => 13], 'month'],
    [['achievement_status' => 'APPROVED'], 'achievement_status'], [['academic_year_id' => 999999], 'academic_year_id'], [['division_id' => 999999], 'division_id'],
]);

test('month presets anchor to the chosen calendar month and fill actual zero months', function (string $period, int $months) {
    $actor = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    analyticsRow($service, at: '2025-12-31 17:00:00');
    $data = $this->actingAs($actor)->getJson(route('dashboard', ['period' => $period, 'year' => 2026, 'month' => 1]))->assertOk()->json();
    expect(analyticsChart($data, 'submissions')['labels'])->toHaveCount($months)
        ->and(array_sum(analyticsChart($data, 'submissions')['series'][0]['values']))->toBe(1)
        ->and($data['filters']['date_to'])->toBe('2026-01-31');
})->with([['month', 1], ['3', 3], ['6', 6], ['12', 12]]);

test('unassigned legacy achievements are counted by calendar without changing their historical assignment or scores', function () {
    $this->seed(AchievementOptionSeeder::class);
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $record = achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-10-10']);
    achievementTransition($record, $admin, 'verify');
    $period = AchievementAcademicYear::create(['name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'is_active' => true]);
    $before = $record->fresh()->getAttributes();
    $data = $this->actingAs($admin)->getJson(route('dashboard', ['academic_year_id' => $period->id]))->assertOk()->json();
    expect($data['achievements'])->toMatchArray(['total' => 1, 'verified' => 1, 'missingPoints' => true])
        ->and($record->fresh()->getAttributes())->toBe($before)->and($record->fresh()->academic_year_id)->toBeNull()
        ->and(AchievementScore::count())->toBe(0);
});

test('JSON analytics denies students inactive and revoked actors and leaves student UI unchanged', function () {
    $student = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($student)->getJson(route('dashboard'))->assertForbidden();
    $this->get(route('dashboard'))->assertOk()->assertSee('Perjalanan Prestasimu')->assertDontSee('data-analytics-dashboard', false);
    $inactive = User::factory()->create(['is_active' => false])->assignRole('super_admin');
    $this->actingAs($inactive)->getJson(route('dashboard'))->assertForbidden();
    $admin = User::factory()->create()->assignRole('super_admin');
    $admin->roles->first()->revokePermissionTo('view-submission');
    $this->actingAs($admin)->getJson(route('dashboard'))->assertForbidden();
});

test('query count stays bounded as the number of source submissions grows', function () {
    $actor = User::factory()->create()->assignRole('super_admin');
    $service = ServiceType::factory()->create();
    analyticsRow($service);
    $this->actingAs($actor)->getJson(route('dashboard'))->assertOk();
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->getJson(route('dashboard'))->assertOk();
    $one = count(DB::getQueryLog());
    DB::disableQueryLog();
    for ($i = 0; $i < 20; $i++) {
        analyticsRow($service);
    }
    DB::flushQueryLog();
    DB::enableQueryLog();
    $data = $this->getJson(route('dashboard'))->assertOk()->json();
    $many = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($many)->toBeLessThanOrEqual($one + 1)->and($data['recent'])->toHaveCount(4);
});

<?php

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementScore;
use App\Models\AchievementSettingHistory;
use App\Models\Division;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use App\Services\Achievements\LeaderboardSettings;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\AchievementOptionSeeder;
use Database\Seeders\DivisionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed([AchievementOptionSeeder::class, DivisionSeeder::class]);
    Storage::fake('submissions');
    $this->travelTo(now('UTC')->setDate(2026, 10, 22)->setTime(17, 10)); // 23 October, 00:10 WIB.
});

function simpleSetting(User $admin, string $operation, array $data): mixed
{
    return app(AchievementSettings::class)->execute($admin, $operation, ['reason' => 'Konfigurasi fixture terisolasi', 'confirmed' => 1, ...$data]);
}

function simpleYear(User $admin, array $extra = []): AchievementAcademicYear
{
    return simpleSetting($admin, 'period', ['name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS', ...$extra]);
}

function simplePayload(User $admin, ?AchievementAcademicYear $year = null): array
{
    $state = app(LeaderboardSettings::class)->form($admin, $year?->id, $year === null);

    return ['academic_year_id' => $year?->id, 'state_token' => $state['token'], 'year_name' => '2026/2027',
        'starts_on' => $year?->starts_on->format('Y-m-d') ?? '2026-07-01', 'ends_on' => $year?->ends_on->format('Y-m-d') ?? '2027-06-30',
        'effective_on' => $state['effective'] ?? '2026-10-23', 'group_method' => $state['policy']?->group_method ?? 'FULL',
        'rules' => $state['matrix'], 'student_publication' => false, 'public_publication' => false];
}

function simpleApprovedYear(User $admin): AchievementAcademicYear
{
    return app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin), 'approval_confirmed' => 1]);
}

function simpleRecord(User $student, array $extra = []): Achievement
{
    return achievementSave($student, [...achievementPayload($student), 'year' => 2026, 'activity_date' => '2026-10-06', ...$extra]);
}

it('requires explicit public identity consent on the simple form and audits enabling and withdrawing it', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    achievementTransition(simpleRecord($student), $admin, 'verify');
    $data = [...simplePayload($admin, $year), 'public_publication' => 1, 'show_public_identity' => 1];
    $this->actingAs($admin)->post(route('achievements.settings', 'save'), $data)->assertSessionHasErrors('public_identity_approved');
    expect($year->fresh()->public_identity_mode)->toBe('ALIAS');
    $this->post(route('achievements.settings', 'save'), [...$data, 'public_identity_approved' => 1])->assertRedirect()->assertSessionHasNoErrors();
    expect($year->fresh()->public_identity_mode)->toBe('NAME')->and(app(AchievementLeaderboard::class)->forPublic()['top'][0]['name'])->toBe($student->name);
    $history = AchievementSettingHistory::where('event', 'LEADERBOARD_SAVED')->latest('id')->first();
    expect($history->snapshot['after']['public_identity_mode'])->toBe('NAME');
    // Omission in an older API client preserves consent; explicit opt-out revokes it.
    app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year->fresh()), 'public_publication' => 1]);
    expect($year->fresh()->public_identity_mode)->toBe('NAME');
    app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year->fresh()), 'public_publication' => 1, 'show_public_identity' => 0]);
    expect(app(AchievementLeaderboard::class)->forPublic()['top'][0]['name'])->toBe('Peserta Peringkat 1');
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
});

it('uses the WIB calendar date on the effective day for either verifier even before midnight UTC', function (string $role) {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    $reviewer = $role === 'super_admin' ? $admin : achievementActor($role);
    $record = achievementTransition(simpleRecord($student), $reviewer, 'verify');
    expect($year->policy->effective_on->format('Y-m-d'))->toBe('2026-10-23');
    expect(app(AchievementScoring::class)->effective($year->policy))->toBeTrue();
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000)->and($record->verifications()->count())->toBe(1);
    $this->actingAs($student)->get(route('achievements.show', $record))->assertOk()->assertSee('300,00')->assertDontSee('Tanggal berlaku kebijakan poin belum tiba.');
})->with(['super_admin', 'kepala_bagian']);

it('requires initial institutional approval and saves all sections and eligible points atomically', function () {
    $admin = achievementActor('super_admin');
    $year = simpleYear($admin);
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(simpleRecord($student), $admin, 'verify');
    $data = simplePayload($admin, $year);
    expect(fn () => app(LeaderboardSettings::class)->save($admin, $data))->toThrow(ValidationException::class);
    expect(AchievementPointPolicy::count())->toBe(0)->and(AchievementScore::count())->toBe(0);
    $this->actingAs($admin)->post(route('achievements.settings', 'save'), [...$data, 'approval_confirmed' => 1, 'student_publication' => 1])->assertRedirect();
    expect($year->fresh()->student_publication)->toBeTrue()->and($year->fresh()->public_publication)->toBeFalse();
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000)->and($record->verifications()->count())->toBe(1);
    expect($year->fresh()->policy->status)->toBe('ACTIVE');
});

it('repairs missing approved scores on an ordinary save without a reason confirmation duplicate year or new policy', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(simpleRecord($student), $admin, 'verify');
    // Reproduce the old skipped calculation in this isolated test database only.
    DB::table('achievement_scores')->where('achievement_id', $record->id)->delete();
    $generation = $year->fresh()->score_generation;
    foreach ([1, 2] as $attempt) {
        $this->actingAs($admin)->post(route('achievements.settings', 'save'), simplePayload($admin, $year->fresh()))->assertRedirect();
    }
    expect(AchievementAcademicYear::count())->toBe(1)->and(AchievementPointPolicy::count())->toBe(1)->and(AchievementScore::count())->toBe(1);
    expect($year->fresh()->score_generation)->toBe($generation)->and(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    expect($record->verifications()->count())->toBe(1);
});

it('confirms a point change once and keeps the old policy scores and verification unchanged', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(simpleRecord($student), $admin, 'verify');
    $oldPolicy = $year->policy;
    $data = simplePayload($admin, $year);
    $data['rules']['FIRST']['NATIONAL'] = 350;
    expect(fn () => app(LeaderboardSettings::class)->save($admin, $data))->toThrow(ValidationException::class);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    app(LeaderboardSettings::class)->save($admin, [...$data, 'approval_confirmed' => 1]);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(35000)->and(AchievementScore::count())->toBe(2);
    expect($oldPolicy->rules()->where('rank_code', 'FIRST')->where('level_code', 'NATIONAL')->sole()->points)->toBe(300);
    expect($record->verifications()->count())->toBe(1)->and(AchievementScore::orderBy('id')->first()->points_cents)->toBe(30000);
});

it('prepares approved scheduled points but exposes none until the chosen WIB date without a job or second save', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(simpleRecord($student), $admin, 'verify');
    app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year), 'effective_on' => '2026-10-24', 'public_publication' => 1, 'approval_confirmed' => 1]);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(0)->and(app(AchievementLeaderboard::class)->forPublic()['ready'])->toBeFalse();
    expect($year->fresh()->policy->effective_on->format('Y-m-d'))->toBe('2026-10-24');
    $nextStudent = achievementActor('mahasiswa');
    achievementTransition(simpleRecord($nextStudent), $admin, 'verify');
    expect(app(AchievementLeaderboard::class)->personal($nextStudent)['cents'])->toBe(0);
    $this->travelTo(now('UTC')->setDate(2026, 10, 23)->setTime(17, 1));
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000)->and(app(AchievementLeaderboard::class)->forPublic()['ready'])->toBeTrue();
    expect(app(AchievementLeaderboard::class)->personal($nextStudent)['cents'])->toBe(30000);
    expect($record->verifications()->count())->toBe(1);
});

it('controls student and public visibility separately and reveals no private identity through a hidden period URL', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    achievementTransition(simpleRecord($student), $admin, 'verify');
    app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year), 'student_publication' => 1]);
    expect(app(AchievementLeaderboard::class)->page($student)['leaderboard']->total())->toBe(1);
    $public = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect($public['visible'])->toBeFalse()->and($public['rows'])->toBeNull()->and($public['stats'])->toBeNull();
    $pmb = Division::where('code', 'PMB')->sole();
    $this->get(route('public.division', ['slug' => $pmb->slug, 'academic_year_id' => $year->id]))->assertOk()->assertDontSee('id="division-achievements"', false)->assertDontSee($student->nim);
    $this->get(route('home'))->assertOk()->assertDontSee('id="home-achievements-heading"', false);
    app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year->fresh()), 'public_publication' => 1]);
    $public = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect($public['participants_total'])->toBe(1)->and($public['names_published'])->toBeFalse()->and(json_encode($public))->not->toContain($student->nim, $student->email, $student->name);
    expect(app(AchievementLeaderboard::class)->page($student)['leaderboard']->total())->toBe(0);
});

it('validates reversed overlapping duplicate and historically unsafe ranges while allowing a confirmed safe extension', function () {
    $admin = achievementActor('super_admin');
    $year = simpleYear($admin, ['ends_on' => '2026-09-30']);
    app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year), 'approval_confirmed' => 1]);
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(simpleRecord($student, ['activity_date' => '2026-09-10']), $admin, 'verify');
    $late = achievementTransition(simpleRecord($student, ['activity_date' => '2026-10-06']), $admin, 'verify');
    foreach ([['ends_on' => '2026-06-01'], ['ends_on' => '2026-09-01']] as $bad) {
        expect(fn () => app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin, $year->fresh()), ...$bad, 'approval_confirmed' => 1]))->toThrow(ValidationException::class);
    }
    $data = [...simplePayload($admin, $year->fresh()), 'ends_on' => '2027-06-30'];
    expect(fn () => app(LeaderboardSettings::class)->save($admin, $data))->toThrow(ValidationException::class);
    app(LeaderboardSettings::class)->save($admin, [...$data, 'approval_confirmed' => 1]);
    expect($late->fresh()->academic_year_id)->toBe($year->id)->and(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(60000);
    expect($record->verifications()->count())->toBe(1)->and($year->fresh()->starts_on->format('Y-m-d'))->toBe('2026-07-01');
    expect(fn () => app(LeaderboardSettings::class)->save($admin, [...simplePayload($admin), 'approval_confirmed' => 1]))->toThrow(ValidationException::class);
});

it('selects existing years without duplication and preserves historical period policies and scores', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $old = simpleYear($admin, ['name' => '2025/2026', 'starts_on' => '2025-07-01', 'ends_on' => '2026-06-30', 'is_active' => false, 'policy_id' => $year->policy_id]);
    $student = achievementActor('mahasiswa');
    achievementTransition(simpleRecord($student), $admin, 'verify');
    app(LeaderboardSettings::class)->save($admin, simplePayload($admin, $old));
    expect(AchievementAcademicYear::count())->toBe(2)->and($old->fresh()->is_active)->toBeTrue()->and($year->fresh()->is_active)->toBeFalse();
    expect($year->fresh()->policy_id)->toBe($year->policy_id)->and(app(AchievementLeaderboard::class)->ranked($year)->first()->total_cents)->toEqual(30000);
});

it('rejects a stale repeated save without creating duplicate policies scores or years', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $data = simplePayload($admin, $year);
    app(LeaderboardSettings::class)->save($admin, $data);
    expect(fn () => app(LeaderboardSettings::class)->save($admin, $data))->toThrow(ValidationException::class);
    expect(AchievementAcademicYear::count())->toBe(1)->and(AchievementPointPolicy::count())->toBe(1);
});

it('denies configuration writes to every other role and keeps the deletion and restoration policies untouched', function (string $role, string $division) {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $actor = achievementActor($role, $division);
    $data = simplePayload($admin, $year);
    $this->actingAs($actor)->post(route('achievements.settings', 'save'), $data)->assertForbidden();
    expect(fn () => app(LeaderboardSettings::class)->save($actor, $data))->toThrow(AuthorizationException::class);
})->with([['mahasiswa', 'PMB'], ['kepala_bagian', 'PMB'], ['kepala_bagian', 'KWI'], ['kepala_bagian', 'KAL'], ['kepala_lpka', 'PMB']]);

it('rolls back a failed audit together with policy replacement and scores', function () {
    $admin = achievementActor('super_admin');
    $year = simpleApprovedYear($admin);
    $student = achievementActor('mahasiswa');
    achievementTransition(simpleRecord($student), $admin, 'verify');
    $data = simplePayload($admin, $year);
    $data['rules']['FIRST']['NATIONAL'] = 350;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit failed'));
    expect(fn () => app(LeaderboardSettings::class)->save($admin, [...$data, 'approval_confirmed' => 1]))->toThrow(RuntimeException::class);
    expect(AchievementPointPolicy::count())->toBe(1)->and(AchievementScore::count())->toBe(1)->and(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
});

it('renders one simple save form without routine reasons accordions or technical terminology', function () {
    $admin = achievementActor('super_admin');
    simpleApprovedYear($admin);
    $response = $this->actingAs($admin)->get(route('achievements.index', ['tab' => 'settings']))->assertOk()->assertSee('Pengaturan Leaderboard')->assertSeeInOrder(['Tahun Ajaran', 'Poin Prestasi', 'Tampilan Leaderboard'])->assertSee('Ubah Tabel Poin')->assertSee('Berlaku mulai');
    $dom = new DOMDocument;
    $dom->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//form[@data-leaderboard-settings]')->length)->toBe(1)
        ->and($xpath->query('//form[@data-leaderboard-settings]//button[@type="submit"]')->length)->toBe(1)
        ->and($xpath->query('//form[@data-leaderboard-settings]//details | //form[@data-leaderboard-settings]//*[@name="reason"]')->length)->toBe(0);
    $formText = $xpath->query('//form[@data-leaderboard-settings]')->item(0)->textContent;
    expect($formText)->not->toContain('Snapshot', 'Generasi', 'Hitung ulang', 'Versi kebijakan');
    $this->get(route('achievements.index', ['tab' => 'settings', 'new_year' => 1]))->assertOk()->assertSee('Nama tahun ajaran');
    expect(AchievementAcademicYear::count())->toBe(1);
});

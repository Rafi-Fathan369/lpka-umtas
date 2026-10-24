<?php

use App\Actions\Achievements\RecoverableAchievementAction;
use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\Division;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use Database\Seeders\AchievementOptionSeeder;
use Database\Seeders\DivisionSeeder;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed([DivisionSeeder::class, AchievementOptionSeeder::class]);
    Storage::fake('submissions');
    $this->travelTo(now('UTC')->setDate(2026, 10, 24)->setTime(3, 0));
});

function podiumYear(User $admin, bool $names = true, string $method = 'FULL'): AchievementAcademicYear
{
    $engine = app(AchievementSettings::class);
    $audit = ['reason' => 'Konfigurasi pengujian terisolasi', 'confirmed' => 1];
    $policy = $engine->execute($admin, 'policy', [...$audit, 'name' => 'Poin internal uji', 'effective_on' => '2024-01-01', 'group_method' => $method, 'rules' => app(AchievementScoring::class)->proposedRules()]);
    $policy = $engine->execute($admin, 'activate', [...$audit, 'id' => $policy->id, 'revision' => $policy->revision]);

    return $engine->execute($admin, 'period', [...$audit, 'name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30', 'is_active' => true, 'is_closed' => false,
        'student_publication' => false, 'identity_mode' => 'ALIAS', 'public_identity_mode' => $names ? 'NAME' : 'ALIAS', 'public_identity_approved' => $names, 'policy_id' => $policy->id]);
}

function podiumRecord(User $student, User $admin, string $level = 'NATIONAL', array $extra = []): Achievement
{
    return achievementTransition(achievementSave($student, [...achievementPayload($student), 'year' => 2026, 'activity_date' => '2026-10-06',
        'level_id' => AchievementOption::where('group', 'level')->where('code', $level)->value('id'), ...$extra]), $admin, 'verify');
}

function podiumStudent(string $program): User
{
    $student = achievementActor('mahasiswa');
    $student->forceFill(['study_program' => $program, 'faculty' => 'PRIVATE-UNCONFIRMED-FACULTY'])->save();

    return $student;
}

function podiumUrl(array $filters = []): string
{
    return route('public.division', ['slug' => Division::where('code', 'PMB')->value('slug'), ...$filters]);
}

it('keeps university ranks and all participants regardless of obsolete public cohort parameters', function () {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin);
    $people = [];
    foreach (['INTERNATIONAL', 'NATIONAL', 'PROVINCE', 'CITY'] as $i => $level) {
        $people[] = $student = podiumStudent($i % 2 ? 'Informatika' : 'Keperawatan');
        podiumRecord($student, $admin, $level);
    }
    $data = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect(array_column($data['top'], 'position'))->toBe([1, 2, 3])->and($data['rows']->items()[0]['position'])->toBe(4);
    expect($data['rows']->items()[0]['name'])->toBe($people[3]->name)->and($data['participants_total'])->toBe(4);
    expect($data['stats'])->toBe(['total' => 4, 'national' => 1, 'international' => 1, 'students' => 4]);
    foreach (['program', 'faculty', 'invalid'] as $scope) {
        $response = $this->get(podiumUrl(['ranking_scope' => $scope, 'study_program' => 'Informatika', 'faculty' => 'Rekayasa']))->assertOk();
        foreach ($people as $person) {
            $response->assertSee($person->name)->assertDontSee($person->nim);
        }
        $response->assertDontSee('name="ranking_scope"', false)->assertDontSee('name="study_program"', false)->assertDontSee('PRIVATE-UNCONFIRMED-FACULTY');
    }
    expect($data['scope'])->toBe('university')->and(array_key_exists('programs', $data))->toBeFalse();
    expect(app(AchievementLeaderboard::class)->personal($people[1])['cents'])->toBe($data['top'][1]['points_cents']);
});

it('retains whole university point totals when account program labels change', function () {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin);
    $student = podiumStudent('Prodi Awal');
    podiumRecord($student, $admin);
    $student->forceFill(['study_program' => 'Prodi Sekarang'])->save();
    podiumRecord($student, $admin);
    $data = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect($data['top'][0]['points_cents'])->toBe(60000)->and($data['stats']['total'])->toBe(2);
    expect($data['top'][0]['study_program'])->toBe('Prodi Sekarang');
});

it('keeps anonymous identities private and exposes exactly one academic year filter', function () {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin, names: false);
    $student = podiumStudent('PRIVATE-STUDENT-PROGRAM');
    podiumRecord($student, $admin);
    $data = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect($data['top'][0]['study_program'])->toBeNull();
    $response = $this->get(podiumUrl(['ranking_scope' => 'program', 'study_program' => $student->study_program]))->assertOk()->assertSee('Peserta Peringkat 1')
        ->assertDontSee($student->name)->assertDontSee($student->nim)->assertDontSee($student->study_program)->assertDontSee($student->faculty);
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $dom = new DOMXPath($document);
    expect($dom->query('//form[@data-public-achievement-filter]//select')->length)->toBe(1)
        ->and($dom->query('//form[@data-public-achievement-filter]//select[@name="academic_year_id"]')->length)->toBe(1);
});

it('uses only the signed-in eligible student for the private position panel and keeps guest and staff views impersonal', function () {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin, names: false);
    $first = podiumStudent('Informatika');
    $second = podiumStudent('Informatika');
    podiumRecord($first, $admin, 'INTERNATIONAL');
    podiumRecord($second, $admin);
    $this->get(podiumUrl())->assertOk()->assertDontSee('id="achievement-my-position"', false);
    $this->actingAs($admin)->get(podiumUrl())->assertOk()->assertDontSee('id="achievement-my-position"', false);
    $response = $this->actingAs($second)->get(podiumUrl(['user_id' => $first->id]))->assertOk()->assertSee('Posisi Saya')->assertSee('peringkat 2')->assertSee('300 poin')->assertDontSee($second->nim)->assertDontSee($first->nim);
    expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
    expect(app(AchievementLeaderboard::class)->forPublic($year->id, viewer: $second)['mine'])->toBe(['position' => 2, 'points_cents' => 30000]);
    $second->forceFill(['is_active' => false])->save();
    expect(app(AchievementLeaderboard::class)->forPublic($year->id, viewer: $second)['mine'])->toBeNull();
});

it('uses university position for the selected academic year without modifying active periods', function () {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin);
    $student = podiumStudent('Informatika');
    $other = podiumStudent('Keperawatan');
    podiumRecord($student, $admin);
    podiumRecord($other, $admin, 'INTERNATIONAL');
    $service = app(AchievementLeaderboard::class);
    expect($service->forPublic(viewer: $student)['mine'])->toBe(['position' => 2, 'points_cents' => 30000]);
    $this->actingAs($student)->get(podiumUrl(['ranking_scope' => 'program', 'study_program' => 'Informatika']))->assertOk()->assertSee('peringkat 2');
    $old = app(AchievementSettings::class)->execute($admin, 'period', ['reason' => 'Periode uji sebelumnya', 'confirmed' => 1, 'name' => '2025/2026', 'starts_on' => '2025-07-01', 'ends_on' => '2026-06-30',
        'is_active' => false, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS', 'policy_id' => $year->policy_id]);
    podiumRecord($student, $admin, 'CITY', ['year' => 2025, 'activity_date' => '2025-10-06']);
    expect($service->forPublic($old->id, viewer: $student)['mine'])->toBe(['position' => 1, 'points_cents' => 10000]);
    expect($year->fresh()->is_active)->toBeTrue()->and($old->fresh()->is_active)->toBeFalse();
    $this->actingAs(podiumStudent('Informatika'))->get(podiumUrl())->assertOk()->assertSee('Belum ada poin Anda pada lingkup dan tahun ajaran ini.');
});

it('excludes pending deleted and archived awards from university scores and statistics', function () {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin);
    $student = podiumStudent('Informatika');
    podiumRecord($student, $admin);
    achievementSave($student, [...achievementPayload($student), 'year' => 2026, 'activity_date' => '2026-10-06']);
    $deleted = podiumRecord($student, $admin, 'INTERNATIONAL');
    app(RecoverableAchievementAction::class)->execute($deleted, $admin, 'delete', ['revision' => $deleted->revision, 'confirmed' => 1, 'reason' => 'Pengujian soft delete']);
    $archived = podiumRecord($student, $admin, 'PROVINCE');
    achievementTransition($archived, $admin, 'archive');
    $data = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect($data['top'][0]['points_cents'])->toBe(30000)->and($data['stats'])->toBe(['total' => 1, 'national' => 1, 'international' => 0, 'students' => 1]);
    expect(Achievement::withTrashed()->count())->toBe(4);
});

it('counts one group event once while retaining policy points and ties for linked and historical participants', function (string $method, int $cents) {
    $admin = achievementActor('super_admin');
    $year = podiumYear($admin, method: $method);
    $owner = podiumStudent('Informatika');
    $member = podiumStudent('Informatika');
    $data = achievementPayload($owner);
    $data['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $data['participants'][] = ['nim' => $member->nim, 'name' => $member->name, 'study_program' => $member->study_program];
    $data['participants'][] = ['nim' => 'HISTORICAL001', 'name' => 'Nama peserta historis terverifikasi', 'study_program' => 'Informatika'];
    $record = achievementSave($owner, [...$data, 'year' => 2026, 'activity_date' => '2026-10-06']);
    $record = achievementTransition($record, $admin, 'link', ['participant_id' => $record->participants()->where('nim', $member->nim)->sole()->id, 'user_id' => $member->id]);
    achievementTransition($record, $admin, 'verify');
    $data = app(AchievementLeaderboard::class)->forPublic($year->id);
    expect(array_column($data['top'], 'position'))->toBe([1, 1, 1])->and(array_column($data['top'], 'points_cents'))->toBe([$cents, $cents, $cents]);
    expect($data['stats'])->toBe(['total' => 1, 'national' => 1, 'international' => 0, 'students' => 3]);
    $this->get(podiumUrl())->assertOk()->assertSee('Nama peserta historis terverifikasi')->assertDontSee('HISTORICAL001');
})->with([['FULL', 30000], ['SPLIT', 10000]]);

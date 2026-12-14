<?php

use App\Actions\Achievements\RecoverableAchievementAction;
use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\AchievementScore;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use App\Services\Achievements\LeaderboardSettings;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed(AchievementOptionSeeder::class);
    Storage::fake('submissions');
    $this->travelTo(now('UTC')->setDate(2026, 10, 24)->setTime(3, 0));
});

function studentDashboardYear(User $admin, string $effective = '2024-01-01', string $group = 'FULL'): AchievementAcademicYear
{
    $engine = app(AchievementSettings::class);
    $audit = ['reason' => 'Pengaturan pengujian terisolasi', 'confirmed' => 1];
    $policy = $engine->execute($admin, 'policy', [...$audit, 'name' => 'Aturan poin uji', 'effective_on' => $effective, 'group_method' => $group, 'rules' => app(AchievementScoring::class)->proposedRules()]);
    $policy = $engine->execute($admin, 'activate', [...$audit, 'id' => $policy->id, 'revision' => $policy->revision]);

    return $engine->execute($admin, 'period', [...$audit, 'name' => 'Tahun Ajaran 2026/2027 Semester Ganjil/Genap', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30',
        'is_active' => true, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS', 'policy_id' => $policy->id]);
}

function studentDashboardRecord(User $student, array $extra = []): Achievement
{
    return achievementSave($student, [...achievementPayload($student), 'year' => 2026, 'activity_date' => '2026-10-06', ...$extra]);
}

function studentDashboardDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

it('welcomes an authenticated student with four real empty metrics and only achievement navigation', function () {
    $student = achievementActor('mahasiswa');
    $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertAuthenticatedAs($student);
    $response = $this->get(route('dashboard'))->assertOk()->assertSee('Perjalanan Prestasimu')->assertSee($student->name)
        ->assertSee('Belum ada prestasi tercatat. Mulai dokumentasikan pencapaianmu.')->assertSee('Peringkat belum tersedia.');
    foreach (['Ringkasan pengajuan layanan Anda.', 'Pengajuan dan dokumen milik Anda', 'Buat Pengajuan', 'Total pengajuan', 'Sedang diproses', 'Layanan dan tindak lanjut', 'Riwayat pengajuan', 'Monitoring LPJ'] as $old) {
        $response->assertDontSee($old);
    }
    $dom = studentDashboardDom($response->getContent());
    expect($dom->query('//main')->item(0)->textContent)->not->toContain('Pengajuan Saya');
    expect($dom->query('//header//a[@href="'.route('notifications.index').'"]')->length)->toBe(1);
    expect($dom->query('//dl[@aria-label="Ringkasan prestasi"]/div')->length)->toBe(4)
        ->and($dom->query('//h1')->length)->toBe(1)
        ->and($dom->query('//*[@id="student-corrections"]')->length)->toBe(0);
    foreach (['dashboard', 'achievements.index', 'student-services.index', 'ai.assistant', 'profile.edit'] as $route) {
        expect($dom->query('//*[@aria-label="Menu mahasiswa"]//a[@href="'.route($route).'"]')->length)->toBe(1);
    }
    expect($dom->query('//*[@data-flux-sidebar]//a[@data-website-return]')->length)->toBe(1);
    foreach (['achievements.create', 'achievements.index', 'notifications.index', 'ai.assistant', 'profile.edit', 'student-services.index'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $response->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('counts events once for owners and explicitly linked group members without leaking foreign or deleted records', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $other = achievementActor('mahasiswa');
    studentDashboardYear($admin);
    studentDashboardRecord($student, ['competition' => 'Pencapaian sendiri']);
    achievementTransition(studentDashboardRecord($student, ['competition' => 'Pencapaian diverifikasi']), $admin, 'verify');
    $correction = achievementTransition(studentDashboardRecord($student), $admin, 'note', ['reason' => 'Sertifikat harus lebih jelas']);
    $group = studentDashboardRecord($other, ['competition' => 'Kompetisi kelompok tertaut', 'participation_id' => AchievementOption::where('code', 'GROUP')->value('id'),
        'participants' => [...achievementPayload($other)['participants'], ...achievementPayload($student)['participants']]]);
    $this->actingAs($student)->get(route('achievements.show', $group))->assertForbidden();
    $participant = $group->participants()->where('nim', $student->nim)->sole();
    $group = achievementTransition($group, $admin, 'link', ['participant_id' => $participant->id, 'user_id' => $student->id]);
    achievementTransition(studentDashboardRecord($other, ['competition' => 'PRIVATE-FOREIGN-COMPETITION']), $admin, 'verify');
    $deleted = studentDashboardRecord($student, ['competition' => 'PRIVATE-DELETED-ENTRY']);
    app(RecoverableAchievementAction::class)->execute($deleted, $admin, 'delete', ['revision' => $deleted->revision, 'reason' => 'Data uji', 'confirmed' => 1]);
    $archived = studentDashboardRecord($student, ['competition' => 'PRIVATE-ARCHIVED-ENTRY']);
    achievementTransition($archived, $admin, 'archive');
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee($group->competition)->assertSee('Sertifikat harus lebih jelas')
        ->assertDontSee('PRIVATE-FOREIGN-COMPETITION')->assertDontSee('PRIVATE-DELETED-ENTRY')->assertDontSee('PRIVATE-ARCHIVED-ENTRY');
    expect($response->viewData('studentDashboard')['stats'])->toBe(['total' => 4, 'pending' => 3, 'verified' => 1, 'corrections' => 1]);
    $this->get(route('achievements.show', $group))->assertOk();
    $this->get(route('achievements.edit', $group))->assertForbidden();
    $this->get(route('achievements.edit', $correction))->assertOk();
    $dom = studentDashboardDom($response->getContent());
    expect($dom->query('//a[@href="'.route('achievements.edit', $correction).'"]')->length)->toBeGreaterThan(0)
        ->and($dom->query('//a[@href="'.route('achievements.edit', $group).'"]')->length)->toBe(0);
});

it('matches the public university rank including historical participants while revealing only the students own summary', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $year = studentDashboardYear($admin);
    achievementTransition(studentDashboardRecord($student, ['level_id' => AchievementOption::where('code', 'CITY')->value('id')]), $admin, 'verify');
    achievementTransition(achievementSave($admin, [...achievementPayload(), 'competition' => 'PRIVATE-HISTORICAL-COMPETITION', 'year' => 2026, 'activity_date' => '2026-10-07']), $admin, 'verify');
    $public = app(AchievementLeaderboard::class)->forPublic($year->id, viewer: $student);
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('#2')->assertSee('Tahun Ajaran 2026/2027')
        ->assertDontSee('Semester Ganjil/Genap')->assertDontSee('PRIVATE-HISTORICAL-COMPETITION')->assertDontSee('Peserta Historis');
    $data = $response->viewData('studentDashboard');
    expect($data['personal']['rank'])->toBe($public['mine']['position'])->toBe(2)
        ->and($data['personal']['cents'])->toBe($public['mine']['points_cents'])
        ->and($data['verifiedInPeriod'])->toBe(1);
    $this->get($data['leaderboardUrl'])->assertOk();
});

it('uses only the active year for summary points without losing all period achievement counts', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $year = studentDashboardYear($admin);
    $old = app(AchievementSettings::class)->execute($admin, 'period', ['reason' => 'Periode uji lama', 'confirmed' => 1, 'name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30',
        'is_active' => false, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS', 'policy_id' => $year->policy_id]);
    achievementTransition(studentDashboardRecord($student), $admin, 'verify');
    $record = achievementTransition(studentDashboardRecord($student, ['year' => 2024, 'activity_date' => '2024-10-10']), $admin, 'verify');
    expect($record->academic_year_id)->toBe($old->id);
    $data = $this->actingAs($student)->get(route('dashboard'))->assertOk()->viewData('studentDashboard');
    expect($data['stats']['verified'])->toBe(2)->and($data['personal']['cents'])->toBe(30000)->and($data['verifiedInPeriod'])->toBe(1);
});

it('shows no invented rank for unconfigured or not yet effective policies and does not write scores on GET', function (bool $future) {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    if ($future) {
        studentDashboardYear($admin, '2026-11-01');
    }
    achievementTransition(studentDashboardRecord($student), $admin, 'verify');
    $count = AchievementScore::count();
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('Peringkat belum tersedia.')
        ->assertSee('Poin belum dapat dihitung. Periksa periode dan aturan poin.');
    expect($response->viewData('studentDashboard')['personal']['rank'])->toBeNull()
        ->and($response->viewData('studentDashboard')['personal']['cents'])->toBe(0)->and(AchievementScore::count())->toBe($count);
})->with([false, true]);

it('displays split group points without duplicate events or needless decimals', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $other = achievementActor('mahasiswa');
    $year = studentDashboardYear($admin, group: 'SPLIT');
    // Existing 5-point city participation rule, split between two explicit members.
    $record = studentDashboardRecord($student, ['level_id' => AchievementOption::where('code', 'CITY')->value('id'), 'rank_id' => AchievementOption::where('group', 'rank')->where('code', 'PARTICIPANT')->value('id'),
        'participation_id' => AchievementOption::where('code', 'GROUP')->value('id'), 'participants' => [...achievementPayload($student)['participants'], ...achievementPayload($other)['participants']]]);
    $participant = $record->participants()->where('nim', $other->nim)->sole();
    $record = achievementTransition($record, $admin, 'link', ['participant_id' => $participant->id, 'user_id' => $other->id]);
    achievementTransition($record, $admin, 'verify');
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('2,5 Poin')->assertDontSee('2,50');
    expect($response->viewData('studentDashboard')['stats']['total'])->toBe(1)
        ->and($response->viewData('studentDashboard')['personal']['cents'])->toBe(250);
    expect(app(AchievementLeaderboard::class)->forPublic($year->id, viewer: $student)['mine']['points_cents'])->toBe(250);
});

it('shows only current applicant correction reasons and preserves verified edit restrictions', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(studentDashboardRecord($student), $admin, 'note', ['reason' => 'Perjelas bukti <script>alert(1)</script>']);
    $record->histories()->create(['actor_id' => $admin->id, 'event' => 'INTERNAL', 'revision' => $record->revision, 'reason' => 'PRIVATE-INTERNAL-REASON', 'snapshot' => [], 'created_at' => now()]);
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('Perjelas bukti &lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('PRIVATE-INTERNAL-REASON');
    $this->put(route('achievements.update', $record), [...achievementPayload($student), 'revision' => $record->revision, 'year' => 2026, 'activity_date' => '2026-10-06'])->assertSessionHasNoErrors()->assertRedirect();
    $record = achievementTransition($record->fresh(), $admin, 'verify');
    $response = $this->get(route('dashboard'))->assertOk();
    expect(studentDashboardDom($response->getContent())->query('//a[@href="'.route('achievements.edit', $record).'"]')->length)->toBe(0);
    $this->get(route('achievements.edit', $record))->assertForbidden();
    $this->get(route('dashboard'))->assertDontSee('Perjelas bukti');
});

it('keeps recent and correction lists bounded and ignores client supplied ownership and score filters', function () {
    $student = achievementActor('mahasiswa');
    $admin = achievementActor('super_admin');
    $other = achievementActor('mahasiswa');
    for ($i = 0; $i < 8; $i++) {
        achievementTransition(studentDashboardRecord($student, ['competition' => 'Pencapaian '.$i]), $admin, 'note');
    }
    studentDashboardRecord($other, ['competition' => 'PRIVATE-FILTER-BYPASS']);
    $data = $this->actingAs($student)->get(route('dashboard', ['user_id' => $other->id, 'owner_id' => $other->id, 'points' => 99999, 'academic_year_id' => 999]))->assertOk()->assertDontSee('PRIVATE-FILTER-BYPASS')->viewData('studentDashboard');
    expect($data['stats']['total'])->toBe(8)->and($data['recent'])->toHaveCount(5)->and($data['corrections'])->toHaveCount(3)->and($data['personal']['cents'])->toBe(0);
});

it('retains safe notification access and forbids foreign achievements and file evidence', function () {
    $student = achievementActor('mahasiswa');
    $other = achievementActor('mahasiswa');
    $record = studentDashboardRecord($other, ['certificate_file' => UploadedFile::fake()->createWithContent('cert.pdf', "%PDF-1.4\nprivate\n%%EOF")]);
    $other->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['message' => 'PRIVATE-FOREIGN-NOTIFICATION']]);
    $this->actingAs($student)->get(route('notifications.index'))->assertOk()->assertDontSee('PRIVATE-FOREIGN-NOTIFICATION');
    $this->get(route('achievements.show', $record))->assertForbidden();
    $this->get(route('achievements.edit', $record))->assertForbidden();
    $this->get(route('achievements.file', $record->files()->sole()))->assertForbidden();
    $this->get(route('dashboard'))->assertDontSee('PRIVATE-FOREIGN-NOTIFICATION');
});

it('keeps own points private and available when leaderboard publication is disabled', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $year = studentDashboardYear($admin);
    achievementTransition(studentDashboardRecord($student), $admin, 'verify');
    $settings = app(LeaderboardSettings::class);
    $state = $settings->form($admin, $year->id);
    $settings->save($admin, ['academic_year_id' => $year->id, 'state_token' => $state['token'],
        'starts_on' => $year->starts_on->format('Y-m-d'), 'ends_on' => $year->ends_on->format('Y-m-d'),
        'effective_on' => $state['effective'], 'group_method' => $state['policy']->group_method, 'rules' => $state['matrix'],
        'student_publication' => false, 'public_publication' => false]);
    $response = $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('300 Poin')->assertSee('#1')->assertDontSee('Lihat Leaderboard');
    expect($response->viewData('studentDashboard')['personal']['cents'])->toBe(30000)
        ->and($response->viewData('studentDashboard')['leaderboardUrl'])->toBeNull();
});

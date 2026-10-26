<?php

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementSettingHistory;
use App\Models\Division;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use App\Services\Achievements\PublicAchievementDisplay;
use Database\Seeders\AchievementOptionSeeder;
use Database\Seeders\DivisionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed([DivisionSeeder::class, AchievementOptionSeeder::class]);
    Storage::fake('submissions');
    $this->travelTo(now('UTC')->setDate(2026, 10, 23)->setTime(4, 0));
});

function publicBoardSetting(User $admin, string $operation, array $input): mixed
{
    return app(AchievementSettings::class)->execute($admin, $operation, ['reason' => 'Keputusan publikasi dalam pengujian', 'confirmed' => 1, ...$input]);
}

function publicBoardPolicy(User $admin, string $group = 'FULL', bool $activate = true): AchievementPointPolicy
{
    $policy = publicBoardSetting($admin, 'policy', ['name' => 'Kebijakan internal pengujian', 'effective_on' => '2024-01-01', 'group_method' => $group, 'rules' => app(AchievementScoring::class)->proposedRules()]);

    return $activate ? publicBoardSetting($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision]) : $policy;
}

function publicBoardYear(User $admin, ?AchievementPointPolicy $policy, array $extra = []): AchievementAcademicYear
{
    return publicBoardSetting($admin, 'period', ['name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'is_active' => true, 'is_closed' => false,
        'student_publication' => false, 'identity_mode' => 'ALIAS', 'policy_id' => $policy?->id, ...$extra]);
}

function publicBoardRecord(User $student, User $reviewer, array $extra = []): Achievement
{
    return achievementTransition(achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-10-10', 'certificate_url' => 'https://example.org/PRIVATE-CERTIFICATE', 'notes' => 'PRIVATE-ACHIEVEMENT-NOTE', ...$extra]), $reviewer, 'verify');
}

function publicPmbUrl(array $query = []): string
{
    return route('public.division', ['slug' => Division::where('code', 'PMB')->sole()->slug, ...$query]);
}

function publicBoardDom(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

it('keeps the PMB hero and existing sections and places the new anchor after services with an honest empty state', function () {
    $division = Division::where('code', 'PMB')->sole();
    $division->update(['description' => 'Profil PMB asli', 'duties' => 'Tugas PMB asli']);
    $response = $this->get(publicPmbUrl())->assertOk()->assertSee('Profil PMB asli')->assertSee('Tugas PMB asli')->assertSee('Pengelola Bagian')->assertSee('Pemeringkatan belum tersedia.')
        ->assertSeeInOrder(['href="#division-profile"', 'href="#division-services"', 'href="#division-achievements"', 'href="#division-organizations"'], false);
    $dom = publicBoardDom($response->getContent());
    expect($dom->query('//section[contains(@class,"division-hero")]//h1')->length)->toBe(1)
        ->and($dom->query('//section[@id="division-profile" or @id="division-services" or @id="division-organizations"]')->length)->toBe(3)
        ->and($dom->query('//section[@id="division-achievements"]')->length)->toBe(1);
    foreach (Division::where('code', '!=', 'PMB')->get() as $other) {
        $this->get(route('public.division', $other->slug))->assertOk()->assertDontSee('id="division-achievements"', false);
    }
    $this->get(route('home'))->assertOk()->assertSee('Mahasiswa Berprestasi')->assertSee(publicPmbUrl().'#division-achievements', false);
});

it('shows real top three and a full guest ranking from both admin and PMB verification without exposing private data', function () {
    $admin = achievementActor('super_admin');
    $pmb = achievementActor('kepala_bagian');
    $period = publicBoardYear($admin, publicBoardPolicy($admin), ['public_identity_mode' => 'NAME', 'public_identity_approved' => 1]);
    $names = [];
    foreach (['INTERNATIONAL', 'NATIONAL', 'PROVINCE', 'CITY'] as $index => $level) {
        $student = achievementActor('mahasiswa');
        $names[] = $student->name;
        publicBoardRecord($student, $index % 2 ? $pmb : $admin, ['level_id' => AchievementOption::where('group', 'level')->where('code', $level)->value('id')]);
    }
    $home = $this->get(route('home'))->assertOk()->assertSee('Lihat Prestasi Mahasiswa')->assertDontSee($period->name);
    foreach ($names as $name) {
        $home->assertDontSee($name);
    }
    expect(publicBoardDom($home->getContent())->query('//section[contains(@class,"home-achievements")]//li[contains(@class,"public-achievement-place")]')->length)->toBe(0);
    $this->get(publicPmbUrl())->assertOk()->assertSee($names[3])->assertSee('Program Studi')->assertSee('4')->assertDontSee('PRIVATE-CERTIFICATE')->assertDontSee('PRIVATE-ACHIEVEMENT-NOTE');
    $this->get(route('achievements.index'))->assertRedirect(route('login'));
});

it('does not reuse authenticated student-name publication as public consent and emits only a safe alias projection', function () {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin), ['student_publication' => true, 'identity_mode' => 'NAME']);
    $student = achievementActor('mahasiswa');
    $student->forceFill(['name' => 'PRIVATE-STUDENT-NAME', 'study_program' => 'PRIVATE-PROGRAM'])->save();
    publicBoardRecord($student, $admin);
    foreach ([route('home'), publicPmbUrl()] as $url) {
        $response = $this->get($url)->assertOk()->assertDontSee($student->name)->assertDontSee($student->nim)->assertDontSee($student->email)->assertDontSee('PRIVATE-PROGRAM')->assertDontSee('PRIVATE-CERTIFICATE')->assertDontSee('PRIVATE-ACHIEVEMENT-NOTE');
        if ($url === route('home')) {
            $response->assertDontSee('Peserta Peringkat 1')->assertSee('Lihat Prestasi Mahasiswa');
        } else {
            $response->assertSee('Peserta Peringkat 1');
        }
    }
    $projection = app(AchievementLeaderboard::class)->forPublic();
    expect(array_keys($projection['top'][0]))->toBe(['name', 'study_program', 'points_cents', 'achievements', 'position'])->and($projection['top'][0]['study_program'])->toBeNull()
        ->and($projection['top'][0]['points_cents'])->toBe(app(AchievementLeaderboard::class)->personal($student)['cents']);
});

it('requires a distinct admin attestation for public names and can withdraw it without removing internal points', function () {
    $admin = achievementActor('super_admin');
    $policy = publicBoardPolicy($admin);
    $period = publicBoardYear($admin, $policy);
    $student = achievementActor('mahasiswa');
    publicBoardRecord($student, $admin);
    expect(fn () => publicBoardYear($admin, $policy, ['id' => $period->id, 'revision' => $period->revision, 'public_identity_mode' => 'NAME']))->toThrow(ValidationException::class);
    $period = publicBoardYear($admin, $policy, ['id' => $period->id, 'revision' => $period->revision, 'public_identity_mode' => 'NAME', 'public_identity_approved' => 1]);
    $this->get(publicPmbUrl())->assertOk()->assertSee($student->name)->assertSee($student->study_program)->assertDontSee($student->nim);
    expect(AchievementSettingHistory::where('event', 'PERIOD')->latest('id')->first()->snapshot['public_identity_mode'])->toBe('NAME');
    publicBoardYear($admin, $policy, ['id' => $period->id, 'revision' => $period->revision, 'public_identity_mode' => 'ALIAS']);
    $this->get(publicPmbUrl())->assertOk()->assertDontSee($student->name);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    foreach (['mahasiswa', 'kepala_bagian', 'kepala_lpka'] as $role) {
        expect(fn () => publicBoardSetting(achievementActor($role), 'period', []))->toThrow(AuthorizationException::class);
    }
});

it('counts only verified events once and unique group members with the approved group policy', function (string $method, int $perMember) {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin, $method));
    $owner = achievementActor('mahasiswa');
    $member = achievementActor('mahasiswa');
    $data = achievementPayload($owner);
    $data['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $data['participants'][] = ['nim' => $member->nim, 'name' => $member->name, 'study_program' => $member->study_program];
    $record = achievementSave($owner, [...$data, 'activity_date' => '2024-10-10']);
    $record = achievementTransition($record, $admin, 'link', ['participant_id' => $record->participants()->where('nim', $member->nim)->sole()->id, 'user_id' => $member->id]);
    achievementTransition($record, $admin, 'verify');
    achievementSave($owner, [...achievementPayload($owner), 'activity_date' => '2024-10-10']);
    $data = app(AchievementLeaderboard::class)->forPublic();
    expect($data['stats'])->toBe(['total' => 1, 'national' => 1, 'international' => 0, 'students' => 2]);
    expect(array_column($data['top'], 'points_cents'))->toBe([$perMember, $perMember])->and(array_column($data['top'], 'position'))->toBe([1, 1]);
    $this->get(publicPmbUrl())->assertOk();
})->with([['FULL', 30000], ['SPLIT', 15000]]);

it('combines both semesters at inclusive academic boundaries and uses certificate fallback despite later verification', function () {
    $admin = achievementActor('super_admin');
    $policy = publicBoardPolicy($admin);
    $current = publicBoardYear($admin, $policy);
    $old = publicBoardYear($admin, $policy, ['name' => '2023/2024', 'starts_on' => '2023-07-01', 'ends_on' => '2024-06-30', 'is_active' => false]);
    $student = achievementActor('mahasiswa');
    foreach (['2024-07-01', '2025-01-10', '2025-06-30', '2024-06-30'] as $date) {
        publicBoardRecord($student, $admin, ['activity_date' => $date, 'year' => (int) substr($date, 0, 4)]);
    }
    publicBoardRecord($student, $admin, ['activity_date' => null, 'certificate_date' => '2024-11-01']);
    $leaderboard = app(AchievementLeaderboard::class);
    expect($leaderboard->forPublic()['top'][0]['points_cents'])->toBe(120000)->and($leaderboard->forPublic($old->id)['top'][0]['points_cents'])->toBe(30000);
    $this->get(publicPmbUrl(['academic_year_id' => $old->id]))->assertOk()->assertSee('Tahun Ajaran 2023/2024', false)->assertSee('300');
    $this->get(publicPmbUrl(['academic_year_id' => $current->id]))->assertOk()->assertSee('1.200');
});

it('prepares the board when a policy is unapproved while still labelling real verified statistics', function () {
    $admin = achievementActor('super_admin');
    publicBoardPolicy($admin, activate: false);
    publicBoardYear($admin, null);
    publicBoardRecord(achievementActor('mahasiswa'), $admin);
    $data = app(AchievementLeaderboard::class)->forPublic();
    expect($data['ready'])->toBeFalse()->and($data['top'])->toBe([])->and($data['rows'])->toBeNull()->and($data['stats']['total'])->toBe(1);
    $this->get(publicPmbUrl())->assertOk()->assertSee('Pemeringkatan belum tersedia.');
    $this->get(route('home'))->assertOk()->assertSee('Lihat Prestasi Mahasiswa')->assertDontSee('Pemeringkatan belum tersedia.');
});

it('refreshes public points immediately after reopening archiving reverification and policy recalculation without stale cache', function () {
    $admin = achievementActor('super_admin');
    $policy = publicBoardPolicy($admin);
    $period = publicBoardYear($admin, $policy);
    $student = achievementActor('mahasiswa');
    $record = publicBoardRecord($student, $admin);
    $this->get(publicPmbUrl())->assertOk()->assertSee('300');
    $record = achievementTransition($record, $admin, 'reopen');
    expect(app(AchievementLeaderboard::class)->forPublic()['top'])->toBe([]);
    $this->get(route('home'))->assertOk()->assertDontSee('300');
    $record = achievementTransition($record, $admin, 'verify');
    $record = achievementTransition($record, $admin, 'archive');
    expect(app(AchievementLeaderboard::class)->forPublic()['stats']['total'])->toBe(0);
    $record = achievementTransition($record, $admin, 'restore');
    $rules = app(AchievementScoring::class)->proposedRules();
    $rules['FIRST']['NATIONAL'] = 350;
    $new = publicBoardSetting($admin, 'policy', ['name' => 'Versi baru', 'effective_on' => '2024-01-01', 'group_method' => 'FULL', 'rules' => $rules]);
    $new = publicBoardSetting($admin, 'activate', ['id' => $new->id, 'revision' => $new->revision]);
    publicBoardSetting($admin, 'recalculate', ['id' => $period->id, 'revision' => $period->revision, 'policy_id' => $new->id]);
    $this->get(publicPmbUrl())->assertOk()->assertSee('350')->assertDontSee('300');
    expect(app(AchievementLeaderboard::class)->forPublic()['top'][0]['points_cents'])->toBe(app(AchievementLeaderboard::class)->personal($student)['cents']);
});

it('paginates full rankings and keeps the podium global with tied ranks while homepage fetches only three rows', function () {
    $admin = achievementActor('super_admin');
    $period = publicBoardYear($admin, publicBoardPolicy($admin), ['public_identity_mode' => 'NAME', 'public_identity_approved' => 1]);
    $names = [];
    for ($i = 1; $i <= 26; $i++) {
        $student = achievementActor('mahasiswa');
        $student->forceFill(['name' => 'Nama peserta publik '.$i])->save();
        $names[] = $student->name;
        publicBoardRecord($student, $admin);
    }
    $response = $this->get(publicPmbUrl(['academic_year_id' => $period->id, 'prestasi_page' => 2]))->assertOk()->assertSee($names[0])->assertSee($names[25]);
    $dom = publicBoardDom($response->getContent());
    expect($dom->query('//div[contains(@class,"public-achievement-table")]//tbody/tr')->length)->toBe(3)
        ->and($dom->query('//ol[contains(@class,"public-achievement-podium")]/li')->length)->toBe(3);
    $data = app(AchievementLeaderboard::class)->forPublic($period->id, page: 2);
    expect(array_column($data['top'], 'name'))->toBe(array_slice($names, 0, 3))->and(array_column($data['rows']->items(), 'position'))->toBe([1, 1, 1]);
    expect(array_column($data['rows']->items(), 'name'))->toBe(array_slice($names, 23));
    $firstPage = app(AchievementLeaderboard::class)->forPublic($period->id);
    expect($firstPage['rows']->total())->toBe(23)->and(array_column($firstPage['rows']->items(), 'name'))->toBe(array_slice($names, 3, 20));
    DB::enableQueryLog();
    DB::flushQueryLog();
    $preview = app(AchievementLeaderboard::class)->forPublic(preview: true);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect($preview['top'])->toHaveCount(3)->and($preview['rows'])->toBeNull()->and($preview['periods'])->toBe([]);
    $rankingQueries = array_filter($queries, fn ($q) => str_contains(strtolower($q['query']), 'rank()'));
    expect($rankingQueries)->toHaveCount(1)->and(strtolower(array_values($rankingQueries)[0]['query']))->toContain('limit 3');
});

it('escapes long published identities and ignores internal filtering parameters on the public surface', function () {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin), ['public_identity_mode' => 'NAME', 'public_identity_approved' => 1]);
    $student = achievementActor('mahasiswa');
    $student->forceFill(['name' => str_repeat('Nama panjang ', 10).'<script>bad()</script>', 'study_program' => 'Prodi <b>aman</b>'])->save();
    publicBoardRecord($student, $admin);
    $this->get(publicPmbUrl(['user_id' => 99999, 'status' => 'PENDING']))->assertOk()->assertSee('&lt;script&gt;bad()&lt;/script&gt;', false)->assertDontSee('<script>bad()</script>', false)->assertSee('Prodi &lt;b&gt;aman&lt;/b&gt;', false)->assertSee('300');
});

it('validates the public period and pagination and omits homepage ranking if PMB is inactive', function () {
    $this->getJson(publicPmbUrl(['academic_year_id' => 999999]))->assertUnprocessable()->assertJsonValidationErrors('academic_year_id');
    $this->getJson(publicPmbUrl(['prestasi_page' => -1]))->assertUnprocessable()->assertJsonValidationErrors('prestasi_page');
    $division = Division::where('code', 'PMB')->sole();
    $division->update(['is_active' => false]);
    $this->get(route('home'))->assertOk()->assertDontSee('id="home-achievements-heading"', false);
    $this->get(route('public.division', $division->slug))->assertNotFound();
});

it('keeps page queries bounded and prevents stored browser caches after identity withdrawal', function () {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin));
    publicBoardRecord(achievementActor('mahasiswa'), $admin);
    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get(publicPmbUrl())->assertOk();
    $one = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    for ($i = 0; $i < 12; $i++) {
        publicBoardRecord(achievementActor('mahasiswa'), $admin);
    }
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get(publicPmbUrl())->assertOk();
    $many = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($many)->toBeLessThanOrEqual($one + 2);
    expect($this->get(route('home'))->assertOk()->headers->get('Cache-Control'))->toContain('no-store');
});

it('adapts the shared showcase to real participant counts and omits a duplicate table for up to three', function (int $count) {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin));
    for ($i = 0; $i < $count; $i++) {
        publicBoardRecord(achievementActor('mahasiswa'), $admin);
    }
    foreach ([publicPmbUrl(), route('home')] as $url) {
        $dom = publicBoardDom($this->get($url)->assertOk()->getContent());
        expect($dom->query('//ol[contains(@class,"public-achievement-podium")]/li')->length)->toBe($url === route('home') ? 0 : min(3, $count));
        expect($dom->query('//ol[contains(@class,"has-'.min(3, $count).'")]')->length)->toBe($url === route('home') ? 0 : 1);
        expect($dom->query('//div[contains(@class,"public-achievement-table")]')->length)->toBe($count > 3 && $url === publicPmbUrl() ? 1 : 0);
    }
})->with([1, 2, 3, 4]);

it('formats academic labels and exact integer cents without altering stored values', function () {
    $admin = achievementActor('super_admin');
    $year = publicBoardYear($admin, publicBoardPolicy($admin), ['name' => 'Tahun Ajaran Tahun Ajaran 2024/2025 Semester Ganjil/Genap']);
    publicBoardRecord(achievementActor('mahasiswa'), $admin);
    $response = $this->get(publicPmbUrl())->assertOk()->assertSee('Tahun Ajaran 2024/2025')->assertDontSee('Tahun Ajaran Tahun Ajaran');
    $dom = publicBoardDom($response->getContent());
    expect(trim($dom->query('//select[@name="academic_year_id"]/option')->item(0)->textContent))->toBe('2024/2025');
    expect(trim($dom->query('//p[contains(@class,"public-achievement-points")]/strong')->item(0)->textContent))->toBe('300');
    expect($year->fresh()->name)->toBe($year->name);
    foreach ([0 => '0', 1 => '0,01', 500 => '5', 1250 => '12,5', 1251 => '12,51', 120000 => '1.200'] as $cents => $label) {
        expect(PublicAchievementDisplay::points($cents))->toBe($label);
    }
});

it('ranks verified historical participants without creating accounts and respects the same public identity consent', function () {
    $admin = achievementActor('super_admin');
    $year = publicBoardYear($admin, publicBoardPolicy($admin));
    $student = achievementActor('mahasiswa');
    publicBoardRecord($student, $admin);
    $users = User::count();
    foreach (['Nama historis awal', 'Nama historis terverifikasi'] as $name) {
        $data = achievementPayload();
        $data['participants'][0]['name'] = $name;
        $data['participants'][0]['study_program'] = 'Pendidikan Bahasa Indonesia';
        achievementTransition(achievementSave($admin, [...$data, 'activity_date' => '2024-10-10']), $admin, 'verify');
    }
    $board = app(AchievementLeaderboard::class);
    $public = $board->forPublic();
    expect($public['participants_total'])->toBe(2)->and($public['top'][0]['points_cents'])->toBe(60000)->and($public['top'][0]['name'])->toBe('Peserta Peringkat 1');
    expect(json_encode($public))->not->toContain('NIM001', 'Nama historis', 'Pendidikan Bahasa Indonesia');
    publicBoardYear($admin, $year->policy, ['id' => $year->id, 'revision' => $year->revision, 'public_identity_mode' => 'NAME', 'public_identity_approved' => 1]);
    $this->get(publicPmbUrl())->assertOk()->assertSee('Nama historis terverifikasi')->assertSee('Pendidikan Bahasa Indonesia')->assertDontSee('NIM001');
    expect(User::count())->toBe($users)->and($board->personal($student)['cents'])->toBe(30000);
});

it('never treats unconfirmed existing inactive or mixed-role accounts as historical participants', function () {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin));
    $student = achievementActor('mahasiswa');
    $data = achievementPayload($student);
    achievementTransition(achievementSave($admin, [...$data, 'activity_date' => '2024-10-10']), $admin, 'verify');
    expect(app(AchievementLeaderboard::class)->forPublic()['top'])->toBe([]);
    $linked = publicBoardRecord($student, $admin);
    expect(app(AchievementLeaderboard::class)->forPublic()['top'])->toHaveCount(1);
    $student->forceFill(['is_active' => false])->save();
    expect(app(AchievementLeaderboard::class)->forPublic()['top'])->toBe([]);
    $student->forceFill(['is_active' => true])->save();
    $student->assignRole('super_admin');
    expect(app(AchievementLeaderboard::class)->forPublic()['top'])->toBe([]);
    expect($linked->verifications()->count())->toBe(1);
});

it('uses honest fallbacks for missing account identity and preserves anonymity without name consent', function () {
    $admin = achievementActor('super_admin');
    publicBoardYear($admin, publicBoardPolicy($admin), ['public_identity_mode' => 'NAME', 'public_identity_approved' => 1]);
    $student = achievementActor('mahasiswa');
    publicBoardRecord($student, $admin);
    $student->forceFill(['name' => '', 'study_program' => null])->save();
    $this->get(publicPmbUrl())->assertOk()->assertSee('Peserta Peringkat 1')->assertSee('Program studi belum tersedia')->assertDontSee($student->nim);
});

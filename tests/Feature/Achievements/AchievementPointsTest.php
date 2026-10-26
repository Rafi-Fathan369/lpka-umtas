<?php

use App\Actions\Achievements\SaveAchievementAction;
use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementScore;
use App\Models\AchievementSettingHistory;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed(AchievementOptionSeeder::class);
    Storage::fake('submissions');
});

function pointSetting(User $admin, string $operation, array $data): mixed
{
    return app(AchievementSettings::class)->execute($admin, $operation, ['reason' => 'Keputusan konfigurasi pengujian', 'confirmed' => 1, ...$data]);
}

function pointPolicy(User $admin, ?string $group = 'FULL', bool $activate = true, ?array $rules = null): AchievementPointPolicy
{
    $policy = pointSetting($admin, 'policy', ['name' => 'Poin internal uji', 'effective_on' => '2024-01-01', 'group_method' => $group, 'rules' => $rules ?? app(AchievementScoring::class)->proposedRules()]);

    return $activate ? pointSetting($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision]) : $policy;
}

function pointYear(User $admin, AchievementPointPolicy $policy, array $extra = []): AchievementAcademicYear
{
    return pointSetting($admin, 'period', ['name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'is_active' => true, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS', 'policy_id' => $policy->id, ...$extra]);
}

function datedAchievement(User $student, array $extra = []): Achievement
{
    return achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-10-10', ...$extra]);
}

it('lets either admin or PMB verify once without requiring head approval', function (string $role) {
    $student = achievementActor('mahasiswa');
    $actor = achievementActor($role);
    $record = datedAchievement($student);
    $this->actingAs($actor)->post(route('achievements.transition', [$record, 'verify']), ['revision' => 1, 'confirmed' => 1])->assertRedirect();
    expect($record->fresh()->status)->toBe('VERIFIED')->and($record->verifications()->count())->toBe(1);
    $this->post(route('achievements.transition', [$record, 'verify']), ['revision' => 1, 'confirmed' => 1])->assertForbidden();
    expect($record->verifications()->count())->toBe(1);
})->with(['super_admin', 'kepala_bagian']);

it('proposes exactly 32 internal cells and requires an explicit group decision before activation', function () {
    $admin = achievementActor('super_admin');
    $policy = pointPolicy($admin, null, false);
    expect($policy->status)->toBe('DRAFT')->and($policy->rules()->count())->toBe(32);
    expect(fn () => pointSetting($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision]))->toThrow(ValidationException::class);
    expect(AchievementAcademicYear::count())->toBe(0)->and(AchievementScore::count())->toBe(0);
    $this->actingAs($admin)->get(route('achievements.index', ['tab' => 'settings']))->assertOk()->assertSee('SIMPAN PENGATURAN')->assertSee('Aturan sudah disetujui LPKA?');
});

it('calculates international first national second and actual national general champion from the configured matrix', function (string $level, string $rank, int $points, ?string $subtype) {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $period = pointYear($admin, pointPolicy($admin));
    $record = datedAchievement($student, ['level_id' => AchievementOption::where('group', 'level')->where('code', $level)->value('id'), 'rank_id' => AchievementOption::where('group', 'rank')->where('code', $rank)->value('id'), 'award_subtype' => $subtype]);
    expect(app(AchievementScoring::class)->current()->sum('s.points_cents'))->toBe(0);
    achievementTransition($record, $admin, 'verify');
    expect((int) app(AchievementScoring::class)->current()->sum('s.points_cents'))->toBe($points * 100);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe($points * 100)->and($record->fresh()->academic_year_id)->toBe($period->id);
    $this->actingAs($student)->get(route('achievements.show', $record))->assertOk()->assertSee(number_format($points, 2, ',', '.'));
})->with([['INTERNATIONAL', 'FIRST', 400, null], ['NATIONAL', 'SECOND', 240, null], ['NATIONAL', 'APPRECIATION', 30, 'Juara Umum']]);

it('retains award subtype and certificate date in literal safe exports and never treats internal points as ministry scores', function () {
    $admin = achievementActor('super_admin');
    $period = pointYear($admin, pointPolicy($admin));
    $student = achievementActor('mahasiswa');
    $record = datedAchievement($student, ['rank_id' => AchievementOption::where('code', 'APPRECIATION')->value('id'), 'award_subtype' => 'Juara Umum', 'certificate_date' => '2024-11-01']);
    achievementTransition($record, $admin, 'verify');
    $response = $this->actingAs($admin)->get(route('achievements.export', ['academic_year_id' => $period->id]))->assertOk();
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($path);
    expect($zip->getFromName('xl/worksheets/sheet1.xml'))->toContain('Juara Umum', '2024-11-01', '2024/2025', '30.00', 'bukan skor SIMKATMAWA')->not->toContain('<f>');
    $zip->close();
    unlink($path);
});

it('requires the actual award for appreciation without inventing values for legacy entries', function () {
    $student = achievementActor('mahasiswa');
    expect(fn () => datedAchievement($student, ['rank_id' => AchievementOption::where('code', 'APPRECIATION')->value('id')]))->toThrow(ValidationException::class);
    expect(Achievement::count())->toBe(0);
});

it('uses activity date then certificate date and never verification time or a guessed calendar year', function () {
    $admin = achievementActor('super_admin');
    $policy = pointPolicy($admin);
    $old = pointYear($admin, $policy, ['name' => '2023/2024', 'starts_on' => '2023-07-01', 'ends_on' => '2024-06-30', 'is_active' => false]);
    $current = pointYear($admin, $policy);
    $student = achievementActor('mahasiswa');
    $fallback = datedAchievement($student, ['activity_date' => null, 'certificate_date' => '2024-06-30']);
    $priority = datedAchievement($student, ['certificate_date' => '2025-07-01']);
    $unknown = datedAchievement($student, ['activity_date' => null]);
    foreach ([$fallback, $priority, $unknown] as $record) {
        achievementTransition($record, $admin, 'verify');
    }
    expect($fallback->fresh()->academic_year_id)->toBe($old->id)->and($priority->fresh()->academic_year_id)->toBe($current->id)->and($unknown->fresh()->academic_year_id)->toBeNull();
    expect(AchievementScore::count())->toBe(2);
});

it('combines both semesters inside inclusive academic dates and keeps other years separate', function () {
    $admin = achievementActor('super_admin');
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy);
    $next = pointYear($admin, $policy, ['name' => '2025/2026', 'starts_on' => '2025-07-01', 'ends_on' => '2026-06-30', 'is_active' => false]);
    $student = achievementActor('mahasiswa');
    foreach (['2024-07-01', '2025-01-15', '2025-06-30', '2025-07-01'] as $date) {
        achievementTransition(datedAchievement($student, ['activity_date' => $date, 'year' => (int) substr($date, 0, 4)]), $admin, 'verify');
    }
    $row = app(AchievementLeaderboard::class)->ranked($period)->first();
    expect((int) $row->total_cents)->toBe(90000)->and((int) $row->achievements)->toBe(3);
    expect((int) app(AchievementLeaderboard::class)->ranked($next)->first()->total_cents)->toBe(30000);
});

it('rejects inclusive overlapping periods stale settings and a second active year', function () {
    $admin = achievementActor('super_admin');
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy);
    expect(fn () => pointYear($admin, $policy, ['name' => 'Overlap', 'starts_on' => '2025-06-30', 'ends_on' => '2026-01-01', 'is_active' => false]))->toThrow(ValidationException::class);
    expect(fn () => pointYear($admin, $policy, ['name' => 'Aktif kedua', 'starts_on' => '2025-07-01', 'ends_on' => '2026-06-30']))->toThrow(ValidationException::class);
    expect(fn () => pointYear($admin, $policy, ['id' => $period->id, 'revision' => 0]))->toThrow(ValidationException::class);
    expect(AchievementAcademicYear::count())->toBe(1);
});

it('removes reopened and archived scores immediately while retaining all snapshots and verification rounds', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    pointYear($admin, pointPolicy($admin));
    $record = achievementTransition(datedAchievement($student), $admin, 'verify');
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    $record = achievementTransition($record, $admin, 'reopen');
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(0)->and(AchievementScore::count())->toBe(1);
    $record = achievementTransition($record, achievementActor('kepala_bagian'), 'verify');
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000)->and(AchievementScore::count())->toBe(2)->and($record->verifications()->count())->toBe(2);
    $record = achievementTransition($record, $admin, 'archive');
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(0);
    achievementTransition($record, $admin, 'restore');
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000)->and(AchievementScore::count())->toBe(2);
});

it('marks correction requests and rejects replay without duplicating notes or overwriting prior content', function () {
    $student = achievementActor('mahasiswa');
    $pmb = achievementActor('kepala_bagian');
    $record = datedAchievement($student);
    $oldRevision = $record->revision;
    $record = achievementTransition($record, $pmb, 'note');
    expect($record->correction_required)->toBeTrue();
    expect(fn () => achievementTransition($record, $pmb, 'note', ['revision' => $oldRevision]))->toThrow(ValidationException::class);
    $this->actingAs($student)->get(route('achievements.show', $record))->assertOk()->assertSee('Perlu Perbaikan');
    $record = app(SaveAchievementAction::class)->execute($student, [...achievementPayload($student), 'entry_token' => $record->entry_token, 'revision' => $record->revision], $record);
    expect($record->correction_required)->toBeFalse()->and($record->histories()->where('event', 'NOTE')->count())->toBe(1);
});

it('links team members only after an explicit authorized NIM match and counts group events once', function (string $method, int $perMember) {
    $admin = achievementActor('super_admin');
    $pmb = achievementActor('kepala_bagian');
    $owner = achievementActor('mahasiswa');
    $member = achievementActor('mahasiswa');
    $period = pointYear($admin, pointPolicy($admin, $method));
    $data = achievementPayload($owner);
    $data['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $data['participants'][] = ['nim' => $member->nim, 'name' => $member->name, 'study_program' => 'Manajemen', 'user_id' => $member->id];
    $record = datedAchievement($owner, $data);
    $this->actingAs($member)->get(route('achievements.show', $record))->assertForbidden();
    $participant = $record->participants()->where('nim', $member->nim)->sole();
    expect(fn () => achievementTransition($record, $owner, 'link', ['participant_id' => $participant->id, 'user_id' => $member->id]))->toThrow(AuthorizationException::class);
    $record = achievementTransition($record, $pmb, 'link', ['participant_id' => $participant->id, 'user_id' => $member->id]);
    $this->actingAs($member)->get(route('achievements.show', $record))->assertOk();
    $this->get(route('achievements.edit', $record))->assertForbidden();
    achievementTransition($record, $admin, 'verify');
    expect(app(AchievementLeaderboard::class)->personal($member)['cents'])->toBe($perMember)->and(app(AchievementLeaderboard::class)->personal($owner)['cents'])->toBe($perMember);
    $stats = app(AchievementQuery::class)->statistics($admin, ['academic_year_id' => $period->id]);
    expect($stats['totals']['total'])->toBe(1)->and($stats['totals']['group'])->toBe(1)->and($stats['totals']['students'])->toBe(2)->and($stats['totals']['verified'])->toBe(1);
    expect(app(AchievementQuery::class)->statistics($member, [])['totals']['total'])->toBe(1);
    expect(app(AchievementQuery::class)->statistics($admin, ['study_program' => 'Manajemen'])['totals']['total'])->toBe(1);
})->with([['FULL', 30000], ['SPLIT', 15000]]);

it('rejects foreign participant and mismatched account links and never creates fake accounts', function () {
    $admin = achievementActor('super_admin');
    $record = achievementSave($admin);
    $other = achievementSave($admin);
    $student = achievementActor('mahasiswa');
    $count = User::count();
    expect(fn () => achievementTransition($record, $admin, 'link', ['participant_id' => $record->participants()->sole()->id, 'user_id' => $student->id]))->toThrow(ValidationException::class);
    $this->actingAs($admin)->post(route('achievements.transition', [$record, 'link']), ['revision' => 1, 'confirmed' => 1, 'reason' => 'Test', 'participant_id' => $other->participants()->sole()->id, 'user_id' => $student->id])->assertNotFound();
    expect(User::count())->toBe($count);
});

it('rounds split points deterministically in integer cents including members without accounts', function () {
    expect(app(AchievementScoring::class)->cents(100, 'SPLIT', 3))->toBe(3333);
    expect(app(AchievementScoring::class)->cents(5, 'SPLIT', 8))->toBe(63);
    expect(app(AchievementScoring::class)->cents(100, 'FULL', 3))->toBe(10000);
});

it('uses tied ranks without secret bonuses and gates student publication with anonymous identities', function () {
    $admin = achievementActor('super_admin');
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy);
    $one = achievementActor('mahasiswa');
    $two = achievementActor('mahasiswa');
    foreach ([$one, $two] as $student) {
        achievementTransition(datedAchievement($student), $admin, 'verify');
    }
    $private = app(AchievementLeaderboard::class)->page($one);
    expect($private['leaderboard']->total())->toBe(0)->and((int) $private['myRank']->position)->toBe(1);
    pointYear($admin, $policy, ['id' => $period->id, 'revision' => $period->revision, 'student_publication' => true]);
    $rows = app(AchievementLeaderboard::class)->page($one)['leaderboard']->items();
    expect(array_column($rows, 'position'))->toBe([1, 1])->and(array_keys($rows[0]))->toBe(['name', 'points_cents', 'achievements', 'position']);
    $this->actingAs($one)->getJson(route('achievements.index', ['tab' => 'leaderboard']))->assertOk()->assertDontSee($two->name)->assertDontSee($two->nim)->assertDontSee($two->email)->assertDontSee('example.org/sertifikat');
    $head = achievementActor('kepala_lpka');
    $this->actingAs($head)->get(route('achievements.index', ['tab' => 'leaderboard']))->assertOk()->assertSee($two->name)->assertDontSee($two->nim);
});

it('preserves activated policies and previous score generations until explicit audited recalculation', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy);
    $record = achievementTransition(datedAchievement($student), $admin, 'verify');
    expect(fn () => pointSetting($admin, 'policy', ['id' => $policy->id, 'revision' => $policy->revision, 'name' => 'Overwrite', 'effective_on' => '2024-01-01', 'group_method' => 'FULL', 'rules' => app(AchievementScoring::class)->proposedRules()]))->toThrow(HttpException::class);
    $rules = app(AchievementScoring::class)->proposedRules();
    $rules['FIRST']['NATIONAL'] = 350;
    $new = pointPolicy($admin, 'FULL', true, $rules);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    expect(fn () => pointYear($admin, $new, ['id' => $period->id, 'revision' => $period->revision]))->toThrow(ValidationException::class);
    $preview = app(AchievementScoring::class)->preview($period, $new);
    expect($preview[0]['full'])->toBe(35000)->and(AchievementScore::count())->toBe(1);
    pointSetting($admin, 'recalculate', ['id' => $period->id, 'revision' => $period->revision, 'policy_id' => $new->id]);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(35000)->and(AchievementScore::count())->toBe(2)->and($record->verifications()->count())->toBe(1);
    expect(AchievementScore::orderBy('id')->first()->points_cents)->toBe(30000);
    expect(AchievementSettingHistory::where('event', 'RECALCULATE')->count())->toBe(1);
});

it('backfills eligible verified data on first policy binding and preserves immutable period score history', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(datedAchievement($student), $admin, 'verify');
    expect($record->fresh()->academic_year_id)->toBeNull();
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy);
    expect(AchievementScore::count())->toBe(1)->and($record->fresh()->academic_year_id)->toBe($period->id);
    pointSetting($admin, 'recalculate', ['id' => $period->id, 'revision' => $period->revision, 'policy_id' => $policy->id]);
    $period->refresh();
    expect($record->fresh()->academic_year_id)->toBe($period->id);
    expect(fn () => pointYear($admin, $policy, ['id' => $period->id, 'revision' => $period->revision, 'starts_on' => '2024-06-01']))->toThrow(ValidationException::class);
    expect(fn () => AchievementScore::first()->update(['points_cents' => 1]))->toThrow(LogicException::class);
    expect(fn () => AchievementSettingHistory::first()->delete())->toThrow(LogicException::class);
});

it('rolls back verification and points together when the audit fails', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    pointYear($admin, pointPolicy($admin));
    $record = datedAchievement($student);
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('audit failed'));
    expect(fn () => achievementTransition($record, $admin, 'verify'))->toThrow(RuntimeException::class);
    expect($record->fresh()->status)->toBe('PENDING')->and(AchievementScore::count())->toBe(0)->and($record->verifications()->count())->toBe(0);
});

it('keeps scoring settings forbidden to students PMB and monitoring heads even on direct actions', function (string $role) {
    $actor = achievementActor($role);
    $this->actingAs($actor)->get(route('achievements.index', ['tab' => 'settings']))->assertForbidden();
    $this->post(route('achievements.settings', 'period'), ['reason' => 'bypass', 'confirmed' => 1])->assertForbidden();
    expect(fn () => pointSetting($actor, 'policy', []))->toThrow(AuthorizationException::class);
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

it('shows duplicate warnings without deletion and keeps student warnings scoped to authorized records', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $first = datedAchievement($student);
    $second = datedAchievement($student);
    $private = achievementSave($admin, [...achievementPayload($student), 'activity_date' => '2024-10-10']);
    $this->actingAs($student)->get(route('achievements.show', $second))->assertOk()->assertSee('Data serupa sudah ditemukan.')->assertDontSee('entri '.$private->id.'<', false);
    expect(app(AchievementQuery::class)->similar($second, $student)->modelKeys())->toBe([$first->id]);
    expect(app(AchievementQuery::class)->similar($second, $admin))->toHaveCount(2)->and(Achievement::count())->toBe(3);
});

it('renders personal-only metrics and role dashboards without reviving proposal or LPJ links', function () {
    $admin = achievementActor('super_admin');
    pointYear($admin, pointPolicy($admin));
    $owner = achievementActor('mahasiswa');
    $other = achievementActor('mahasiswa');
    datedAchievement($owner, ['competition' => 'Prestasi Saya Saja']);
    datedAchievement($other, ['competition' => 'Privat Mahasiswa Lain']);
    $this->actingAs($owner)->get(route('achievements.index', ['tab' => 'analytics']))->assertOk()->assertSee('Ringkasan Prestasi Saya')->assertSee('Total Prestasi Saya')->assertDontSee('Privat Mahasiswa Lain')->assertDontSee('Mahasiswa unik');
    foreach (['super_admin', 'kepala_bagian', 'kepala_lpka'] as $role) {
        $actor = achievementActor($role);
        $response = $this->actingAs($actor)->get(route('dashboard'))->assertOk()->assertSee('Prestasi berdasarkan tingkatan');
        if ($role === 'kepala_lpka') {
            $response->assertDontSee('Prestasi Menunggu Verifikasi')->assertDontSee('Privat Mahasiswa Lain');
        } else {
            $response->assertSee('Prestasi Menunggu Verifikasi')->assertSee('Privat Mahasiswa Lain');
        }
    }
});

it('rechecks missing and unsafe certificate evidence before verification of a legacy record', function () {
    $admin = achievementActor('super_admin');
    $record = achievementSave($admin);
    foreach ([null, 'javascript:alert(1)'] as $url) {
        DB::table('achievements')->where('id', $record->id)->update(['certificate_url' => $url]);
        expect(fn () => achievementTransition($record, $admin, 'verify'))->toThrow(ValidationException::class);
    }
    expect($record->verifications()->count())->toBe(0)->and($record->fresh()->status)->toBe('PENDING');
});

it('prevents double credit for one account even after a profile NIM correction', function () {
    $owner = achievementActor('mahasiswa');
    $oldNim = $owner->nim;
    $data = achievementPayload($owner);
    $data['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $data['participants'][] = ['nim' => 'UNLINKED', 'name' => 'Peserta lain', 'study_program' => 'Manajemen'];
    $record = achievementSave($owner, $data);
    $owner->forceFill(['nim' => 'CORRECTED'])->save();
    $data['participants'][] = ['nim' => $owner->nim, 'name' => $owner->name, 'study_program' => 'Informatika'];
    $data['revision'] = $record->revision;
    expect(fn () => app(SaveAchievementAction::class)->execute($owner, $data, $record))->toThrow(ValidationException::class);
    expect($record->participants()->where('nim', $oldNim)->sole()->user_id)->toBe($owner->id);
    expect(fn () => DB::transaction(fn () => DB::table('achievement_participants')->insert(['achievement_id' => $record->id, 'user_id' => $owner->id, 'nim' => 'FORGED', 'name' => 'Duplikat akun', 'study_program' => 'Informatika'])))->toThrow(QueryException::class);
});

it('holds closed-period points until an explicit recalculation and excludes disabled or mixed-role accounts', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy, ['is_closed' => true]);
    achievementTransition(datedAchievement($student), $admin, 'verify');
    expect(AchievementScore::count())->toBe(0);
    pointSetting($admin, 'recalculate', ['id' => $period->id, 'revision' => $period->revision, 'policy_id' => $policy->id]);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    $student->forceFill(['is_active' => false])->save();
    expect(app(AchievementLeaderboard::class)->ranked($period)->count())->toBe(0);
    $student->forceFill(['is_active' => true])->save();
    $student->assignRole('super_admin');
    expect(app(AchievementLeaderboard::class)->ranked($period)->count())->toBe(0);
});

it('paginates tied ranks on the server and only publishes real names after an explicit setting', function () {
    $admin = achievementActor('super_admin');
    $policy = pointPolicy($admin);
    $period = pointYear($admin, $policy, ['student_publication' => true, 'identity_mode' => 'NAME']);
    $student = null;
    for ($i = 0; $i < 21; $i++) {
        $student = achievementActor('mahasiswa');
        achievementTransition(datedAchievement($student), $admin, 'verify');
    }
    $this->actingAs($student)->get(route('achievements.index', ['tab' => 'leaderboard', 'page' => 2]))->assertOk()->assertSee($student->name)->assertDontSee($student->nim)
        ->assertViewHas('leaderboard', fn ($rows) => $rows->total() === 21 && $rows->count() === 1 && $rows->items()[0]['position'] === 1);
});

it('does not grow relationship or role queries per rendered achievement row', function () {
    $admin = achievementActor('super_admin');
    achievementSave($admin);
    $this->actingAs($admin);
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get(route('achievements.index'))->assertOk();
    $one = count(DB::getQueryLog());
    DB::disableQueryLog();
    for ($i = 0; $i < 19; $i++) {
        achievementSave($admin);
    }
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get(route('achievements.index'))->assertOk()->assertViewHas('records', fn ($records) => $records->count() === 20);
    $many = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($many)->toBeLessThanOrEqual($one + 3);
});

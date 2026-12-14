<?php

use App\Actions\Achievements\RecoverableAchievementAction;
use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\AchievementScore;
use App\Models\AchievementSettingHistory;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use App\Services\Achievements\PublicAchievementDisplay;
use App\Services\Audit\AuditRecorder;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed(AchievementOptionSeeder::class);
    Storage::fake('submissions');
});

function recoverySetting(User $admin, string $operation, array $values): mixed
{
    return app(AchievementSettings::class)->execute($admin, $operation, ['reason' => 'Keputusan uji terisolasi', 'confirmed' => 1, ...$values]);
}

function recoveryYear(User $admin): AchievementAcademicYear
{
    return recoverySetting($admin, 'period', ['name' => '2024/2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'is_active' => true, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS']);
}

function recoveryPolicy(User $admin): mixed
{
    return recoverySetting($admin, 'policy', ['name' => 'Kebijakan uji internal', 'effective_on' => '2024-01-01', 'group_method' => 'FULL', 'rules' => app(AchievementScoring::class)->proposedRules()]);
}

function recoveryActivate(User $admin, AchievementAcademicYear $year): mixed
{
    $policy = recoveryPolicy($admin);

    return recoverySetting($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision, 'period_id' => $year->id, 'period_revision' => $year->revision, 'impact_confirmed' => 1]);
}

function recoveryRecord(User $student, array $extra = []): Achievement
{
    return achievementSave($student, [...achievementPayload($student), 'activity_date' => '2024-10-10', ...$extra]);
}

function recoveryRemove(Achievement $record, User $actor, string $operation = 'delete', array $extra = []): Achievement
{
    return app(RecoverableAchievementAction::class)->execute($record, $actor, $operation, ['revision' => $record->revision, 'reason' => 'Duplikasi data uji', 'confirmed' => 1, ...$extra]);
}

it('diagnoses the actual missing-policy configuration and requires impact confirmation before first activation', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $record = achievementTransition(recoveryRecord($student), $admin, 'verify');
    $year = recoveryYear($admin);
    $policy = recoveryPolicy($admin);
    expect($record->fresh()->academic_year_id)->toBeNull()->and(AchievementScore::count())->toBe(0);
    foreach ([$admin, $student, achievementActor('kepala_bagian')] as $actor) {
        $this->actingAs($actor)->get(route('achievements.index'))->assertOk()->assertSee('Poin belum dapat dihitung. Periksa periode dan aturan poin.');
        $this->get(route('achievements.show', $record))->assertOk()->assertSee('Poin menunggu aktivasi kebijakan.');
        $this->get(route('dashboard'))->assertOk()->assertSee('Poin belum dapat dihitung. Periksa periode dan aturan poin.');
    }
    $this->actingAs($admin)->get(route('achievements.index', ['tab' => 'settings']))->assertOk()->assertSee('Usulan poin nasional')->assertSee('Aturan sudah disetujui LPKA?');
    expect(app(AchievementScoring::class)->preview($year, $policy)[0]['full'])->toBe(30000);
    expect(AchievementScore::count())->toBe(0);
    expect(fn () => recoverySetting($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision]))->toThrow(ValidationException::class);
    recoverySetting($admin, 'activate', ['id' => $policy->id, 'revision' => $policy->revision, 'period_id' => $year->id, 'period_revision' => $year->revision, 'impact_confirmed' => 1]);
    expect($record->fresh()->academic_year_id)->toBe($year->id)->and(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(30000);
    expect($record->verifications()->count())->toBe(1)->and(AchievementSettingHistory::where('event', 'FIRST_POLICY_BOUND')->count())->toBe(1);
    expect($year->fresh()->student_publication)->toBeFalse()->and($year->fresh()->ends_on->format('Y-m-d'))->toBe('2025-06-30');
});

it('scores immediately for either independent verifier and displays the same official points throughout', function (string $role, string $rank, int $points, ?string $subtype) {
    $admin = achievementActor('super_admin');
    $year = recoveryYear($admin);
    recoveryActivate($admin, $year);
    $student = achievementActor('mahasiswa');
    $record = recoveryRecord($student, ['rank_id' => AchievementOption::where('group', 'rank')->where('code', $rank)->value('id'), 'award_subtype' => $subtype]);
    expect(AchievementScore::count())->toBe(0);
    $verifier = $role === 'super_admin' ? $admin : achievementActor($role);
    $this->actingAs($verifier)->post(route('achievements.transition', [$record, 'verify']), ['revision' => 1, 'confirmed' => 1])->assertRedirect();
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe($points * 100);
    expect((int) app(AchievementScoring::class)->current()->sum('s.points_cents'))->toBe($points * 100);
    expect(app(AchievementLeaderboard::class)->forPublic($year->id)['top'][0]['points_cents'])->toBe($points * 100);
    foreach ([$student, $admin, $verifier] as $viewer) {
        $this->actingAs($viewer)->get(route('achievements.index'))->assertOk()->assertSee(number_format($points, 2, ',', '.'));
        $this->get(route('achievements.show', $record))->assertOk()->assertSee(number_format($points, 2, ',', '.'));
        $this->get(route('dashboard'))->assertOk()->assertSee($viewer->hasRole('mahasiswa') ? PublicAchievementDisplay::points($points * 100).' Poin' : number_format($points, 2, ',', '.'));
    }
})->with([['super_admin', 'FIRST', 300, null], ['kepala_bagian', 'FIRST', 300, null], ['super_admin', 'SECOND', 240, null], ['kepala_bagian', 'APPRECIATION', 30, 'Juara Umum']]);

it('gives specific date period and draft diagnostics without assigning the wrong academic year', function () {
    $admin = achievementActor('super_admin');
    $year = recoveryYear($admin);
    $student = achievementActor('mahasiswa');
    foreach ([[null, null, 'Tanggal perolehan dan sertifikat belum diisi.'], ['2023-01-01', null, 'Tanggal prestasi tidak masuk tahun ajaran mana pun.'], [null, '2024-10-10', 'Poin menunggu aktivasi kebijakan.']] as [$activity, $certificate, $message]) {
        $record = achievementTransition(recoveryRecord($student, ['year' => (int) substr($activity ?? $certificate ?? '2024', 0, 4), 'activity_date' => $activity, 'certificate_date' => $certificate]), $admin, 'verify');
        $this->actingAs($student)->get(route('achievements.show', $record))->assertOk()->assertSee($message);
        expect($record->fresh()->academic_year_id)->toBe($certificate ? $year->id : null);
    }
    expect(AchievementScore::count())->toBe(0);
});

it('lets Admin or actual PMB independently soft delete pending correction verified and archived achievements', function (string $role, string $state) {
    $admin = achievementActor('super_admin');
    $year = recoveryYear($admin);
    recoveryActivate($admin, $year);
    $student = achievementActor('mahasiswa');
    $actor = $role === 'super_admin' ? $admin : achievementActor('kepala_bagian');
    $record = recoveryRecord($student);
    if (in_array($state, ['VERIFIED', 'ARCHIVED'], true)) {
        $record = achievementTransition($record, $admin, 'verify');
    } elseif ($state === 'CORRECTION') {
        $record = achievementTransition($record, $admin, 'note');
    }
    if ($state === 'ARCHIVED') {
        $record = achievementTransition($record, $admin, 'archive');
    }
    $beforeUsers = User::count();
    $file = $record->files()->create(['slot' => 'certificate', 'version' => 1, 'is_current' => true, 'uploaded_by' => $admin->id, 'original_name' => 'bukti.pdf', 'file_path' => 'achievements/'.$record->id.'/'.str_repeat('a', 40).'.pdf', 'mime_type' => 'application/pdf', 'file_size' => 9, 'sha256' => hash('sha256', '%PDF-test')]);
    Storage::disk('submissions')->put($file->file_path, '%PDF-test');
    $this->actingAs($actor)->post(route('achievements.removal', [$record, 'delete']), ['revision' => $record->revision, 'confirmed' => 1, 'reason' => 'Data duplikat'])->assertRedirect(route('achievements.index', ['deleted' => '1']));
    $deleted = Achievement::withTrashed()->findOrFail($record->id);
    expect($deleted->trashed())->toBeTrue()->and($deleted->getAttribute('deleted_by'))->toBe($actor->id)->and(User::count())->toBe($beforeUsers);
    expect(Achievement::count())->toBe(0)->and($deleted->participants()->count())->toBe(1);
    expect(app(AchievementQuery::class)->statistics($admin, [])['totals']['total'])->toBe(0);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(0)->and(app(AchievementLeaderboard::class)->ranked($year)->count())->toBe(0);
    expect(app(AchievementLeaderboard::class)->forPublic($year->id)['rows']->total())->toBe(0);
    expect(app(AchievementLeaderboard::class)->forPublic($year->id)['participants_total'])->toBe(0)
        ->and(app(AchievementLeaderboard::class)->forPublic($year->id)['top'])->toBe([]);
    $this->get(route('achievements.index'))->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 0);
    $this->get(route('achievements.index', ['deleted' => '1']))->assertOk()->assertSee('Dihapus oleh')->assertSee('Pulihkan Prestasi');
    $this->get(route('achievements.show', $deleted))->assertOk()->assertSee('Pulihkan Prestasi')->assertDontSee('Verifikasi Prestasi');
    $this->get(route('achievements.file', $file))->assertOk();
    $this->actingAs($student)->get(route('achievements.show', $deleted))->assertForbidden();
    $this->get(route('achievements.file', $file))->assertForbidden();
    Storage::disk('submissions')->assertExists($file->file_path);
    expect($deleted->histories()->where('event', 'DELETE')->count())->toBe(1)->and(DB::table('audit_logs')->where('event', 'ACHIEVEMENT_DELETED')->where('subject_id', $record->id)->exists())->toBeTrue();
})->with([['super_admin', 'PENDING'], ['kepala_bagian', 'PENDING'], ['super_admin', 'VERIFIED'], ['kepala_bagian', 'VERIFIED'], ['super_admin', 'CORRECTION'], ['kepala_bagian', 'ARCHIVED']]);

it('denies trash access deletion and recovery to students foreign heads monitoring heads and inactive PMB', function (string $role, string $division, bool $inactive) {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $record = recoveryRecord($student);
    $actor = $role === 'mahasiswa' ? $student : achievementActor($role, $division);
    if ($inactive) {
        $actor->forceFill(['is_active' => false])->save();
    }
    expect(fn () => recoveryRemove($record, $actor))->toThrow(AuthorizationException::class);
    $this->actingAs($actor)->post(route('achievements.removal', [$record, 'delete']), ['revision' => 1, 'confirmed' => 1])->assertForbidden();
    $this->get(route('achievements.index', ['deleted' => '1']))->assertForbidden();
    $deleted = recoveryRemove($record, $admin);
    expect(fn () => recoveryRemove($deleted, $actor, 'recover'))->toThrow(AuthorizationException::class);
    $this->post(route('achievements.removal', [$deleted, 'recover']), ['revision' => $deleted->revision, 'confirmed' => 1, 'reason' => 'Bukan petugas'])->assertForbidden();
})->with([['mahasiswa', 'PMB', false], ['kepala_bagian', 'KWI', false], ['kepala_bagian', 'KAL', false], ['kepala_lpka', 'PMB', false], ['kepala_bagian', 'PMB', true]]);

it('requires confirmation verified deletion reason and a fresh revision and rolls back audit failure', function () {
    $admin = achievementActor('super_admin');
    $year = recoveryYear($admin);
    recoveryActivate($admin, $year);
    $record = achievementTransition(recoveryRecord(achievementActor('mahasiswa')), $admin, 'verify');
    foreach ([['confirmed' => 0], ['reason' => ''], ['revision' => 0]] as $bad) {
        expect(fn () => recoveryRemove($record, $admin, 'delete', $bad))->toThrow(ValidationException::class);
    }
    $historyCount = $record->histories()->count();
    $calls = 0;
    $this->mock(AuditRecorder::class)->shouldReceive('record')->andReturnUsing(function () use (&$calls) {
        if (++$calls === 2) {
            throw new RuntimeException('audit failure after mutation');
        }

        return new AuditLog;
    });
    expect(fn () => recoveryRemove($record, $admin))->toThrow(RuntimeException::class);
    expect($record->fresh()->trashed())->toBeFalse()->and($record->histories()->count())->toBe($historyCount)->and((int) app(AchievementScoring::class)->current()->sum('s.points_cents'))->toBe(30000);
});

it('restores a group as one record with current policy points and preserved users files and old score snapshots', function (string $role) {
    $admin = achievementActor('super_admin');
    $year = recoveryYear($admin);
    recoveryActivate($admin, $year);
    $student = achievementActor('mahasiswa');
    $data = achievementPayload($student);
    $data['participation_id'] = AchievementOption::where('code', 'GROUP')->value('id');
    $data['participants'][] = ['nim' => 'HISTORICAL-MEMBER', 'name' => 'Anggota historis', 'study_program' => 'Manajemen'];
    $record = achievementTransition(recoveryRecord($student, $data), $admin, 'verify');
    $deleted = recoveryRemove($record, $admin);
    $users = User::count();
    $new = recoveryPolicy($admin);
    DB::table('achievement_point_rules')->where('policy_id', $new->id)->where('level_code', 'NATIONAL')->where('rank_code', 'FIRST')->update(['points' => 350]);
    $new = recoverySetting($admin, 'activate', ['id' => $new->id, 'revision' => $new->revision]);
    recoverySetting($admin, 'recalculate', ['id' => $year->id, 'revision' => $year->fresh()->revision, 'policy_id' => $new->id]);
    expect(app(AchievementScoring::class)->current()->count())->toBe(0);
    $actor = $role === 'super_admin' ? $admin : achievementActor('kepala_bagian');
    $restored = recoveryRemove($deleted, $actor, 'recover');
    expect($restored->trashed())->toBeFalse()->and($restored->status)->toBe('VERIFIED')->and($restored->participants()->count())->toBe(2);
    expect(app(AchievementLeaderboard::class)->personal($student)['cents'])->toBe(35000)->and(AchievementScore::count())->toBe(4);
    expect(AchievementScore::orderBy('id')->first()->points_cents)->toBe(30000)->and($restored->verifications()->count())->toBe(1);
    expect($restored->histories()->where('event', 'RECOVER')->count())->toBe(1)->and(User::count())->toBe($users + ($role === 'super_admin' ? 0 : 1));
    expect(fn () => recoveryRemove($restored, $actor, 'recover'))->toThrow(AuthorizationException::class);
})->with(['super_admin', 'kepala_bagian']);

it('does not resurrect points if the restored record has an invalid supporting date or no active policy', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    recoveryYear($admin);
    $record = achievementTransition(recoveryRecord($student), $admin, 'verify');
    $deleted = recoveryRemove($record, $admin);
    DB::table('achievements')->where('id', $record->id)->update(['activity_date' => '2022-01-01']);
    $restored = recoveryRemove($deleted, $admin, 'recover');
    expect($restored->academic_year_id)->toBeNull()->and(AchievementScore::count())->toBe(0);
    $this->actingAs($student)->get(route('achievements.show', $restored))->assertOk()->assertSee('Tanggal prestasi tidak masuk tahun ajaran mana pun.');
});

it('renders a single simple form with three sections without advanced controls or changing dates', function () {
    $admin = achievementActor('super_admin');
    $year = recoverySetting($admin, 'period', ['name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2026-10-23', 'is_active' => true, 'is_closed' => false, 'student_publication' => false, 'identity_mode' => 'ALIAS']);
    $response = $this->actingAs($admin)->get(route('achievements.index', ['tab' => 'settings']))->assertOk()->assertSeeInOrder(['Tahun Ajaran', 'Poin Prestasi', 'Tampilan Leaderboard'])->assertDontSee('Pengaturan Lanjutan')->assertSee('SIMPAN PENGATURAN');
    expect(substr_count($response->getContent(), 'data-leaderboard-section='))->toBe(3);
    expect($response->getContent())->toContain('data-leaderboard-settings')->not->toContain('ach-settings-advanced');
    expect($year->fresh()->ends_on->format('Y-m-d'))->toBe('2026-10-23');
});

it('saves publication through its own authorized form preserving calendar and policy and requiring public name consent', function () {
    $admin = achievementActor('super_admin');
    $year = recoveryYear($admin);
    recoveryActivate($admin, $year);
    $year->refresh();
    $data = ['id' => $year->id, 'revision' => $year->revision, 'student_publication' => 1, 'identity_mode' => 'ALIAS', 'public_identity_mode' => 'NAME', 'confirmed' => 1, 'reason' => 'Publikasi disetujui'];
    $this->actingAs($admin)->post(route('achievements.settings', 'publication'), $data)->assertSessionHasErrors('public_identity_approved');
    $this->post(route('achievements.settings', 'publication'), [...$data, 'public_identity_approved' => 1])->assertRedirect();
    expect($year->fresh()->public_identity_mode)->toBe('NAME')->and($year->fresh()->starts_on->format('Y-m-d'))->toBe('2024-07-01')->and($year->fresh()->policy_id)->toBe($year->policy_id);
});

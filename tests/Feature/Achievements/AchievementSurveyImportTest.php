<?php

use App\Actions\Achievements\ImportAchievementSurveyAction;
use App\Actions\Achievements\SaveAchievementAction;
use App\Actions\Users\SaveUserAccountAction;
use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementScore;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementStudentIdentity;
use App\Services\Achievements\AchievementSurveyMapping;
use Database\Seeders\AchievementOptionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../../Support/AchievementFixtures.php';

beforeEach(function () {
    $this->seed(AchievementOptionSeeder::class);
    Storage::fake('submissions');
    $this->surveyPaths = [];
});

afterEach(function () {
    foreach ($this->surveyPaths as $path) {
        @unlink($path);
    }
});

function surveyWorkbook(object $test, array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'lpka-survey-');
    $test->surveyPaths[] = $path;
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    foreach ([['C' => 'NIM', 'H' => 'Nama Kegiatan/Kompetisi'], ...$rows] as $number => $cells) {
        // Keep the questionnaire row numbers, including its header at row one.
        $number++;
        $xml .= '<row r="'.$number.'">';
        foreach ($cells as $column => $value) {
            $xml .= '<c r="'.$column.$number.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1).'</t></is></c>';
        }
        $xml .= '</row>';
    }
    $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
    $zip->close();

    return $path;
}

function surveyClaim(array $extra = []): array
{
    return [...['A' => '46110', 'B' => 'Mahasiswa Sumber', 'C' => 'C1234567890', 'D' => 'Teknik Mesin', 'H' => 'Kompetisi Contoh', 'I' => '14-15 Mei 2025, Online', 'L' => 'Perorangan', 'M' => 'Nasional', 'O' => 'Juara 2', 'P' => 'https://drive.google.com/open?id=example'], ...$extra];
}

it('preserves longer source NIMs without truncating them', function () {
    expect(app(AchievementSurveyMapping::class)->nims('C12345678901'))->toBe(['C12345678901']);
});

it('keeps incomplete dates unknown and maps actual calendar years', function () {
    $mapping = app(AchievementSurveyMapping::class);
    expect($mapping->date('Juli 2025'))->toBeNull()
        ->and($mapping->date('15 September - 15 Oktober 2025'))->toBeNull()
        ->and($mapping->date('14-15 Mei 2025, Malaysia'))->toBe('2025-05-14')
        ->and($mapping->date('20 September 2024 (Daring)'))->toBe('2024-09-20');
});

it('previews without writing and imports repeated claims once with all source rows retained', function () {
    $admin = achievementActor('super_admin');
    $path = surveyWorkbook($this, [surveyClaim(), surveyClaim(['M' => 'Lokal/Regional'])]);
    $action = app(ImportAchievementSurveyAction::class);
    $preview = $action->execute($admin, $path);
    expect($preview['created'])->toBe(1)->and($preview['duplicates'])->toBe(1)
        ->and(Achievement::count())->toBe(0)->and(DB::table('achievement_survey_imports')->count())->toBe(0);
    $action->execute($admin, $path, true);
    $record = Achievement::sole();
    expect($record->status)->toBe('PENDING')->and($record->correction_required)->toBeTrue()
        ->and($record->year)->toBe(2025)->and($record->level->code)->toBe('IMPORT_UNSPECIFIED')
        ->and($record->verified_at)->toBeNull()->and($record->is_reported)->toBeFalse()
        ->and($record->owner_id)->toBeNull()->and($record->participants()->sole()->nim)->toBe('C1234567890')
        ->and(DB::table('achievement_survey_rows')->count())->toBe(2)
        ->and($record->histories()->where('event', 'IMPORTED')->count())->toBe(1)
        ->and(DB::table('achievement_scores')->count())->toBe(0);
    Storage::disk('submissions')->assertExists(DB::table('achievement_survey_imports')->value('private_path'));
    expect($action->execute($admin, $path, true)['skipped'])->toBe(1)->and(Achievement::count())->toBe(1);
    expect(fn () => achievementTransition($record, $admin, 'verify'))->toThrow(ValidationException::class);
});

it('does not mistake different participants or event years for duplicate claims', function () {
    $path = surveyWorkbook($this, [surveyClaim(), surveyClaim(['C' => 'C2234567890']), surveyClaim(['I' => '14 Mei 2024'])]);
    $result = app(ImportAchievementSurveyAction::class)->execute(achievementActor('super_admin'), $path, true);
    expect($result['created'])->toBe(3)->and(Achievement::count())->toBe(3);
});

it('preserves distinct original ranks when both have unspecified classifications', function () {
    $path = surveyWorkbook($this, [surveyClaim(['O' => 'Juara Harapan']), surveyClaim(['O' => 'Partisipasi/Peserta Terbaik'])]);
    $result = app(ImportAchievementSurveyAction::class)->execute(achievementActor('super_admin'), $path, true);
    expect($result['created'])->toBe(2)->and(Achievement::count())->toBe(2);
});

it('rejects editing a teammate by changing the self reported profile NIM', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $student->forceFill(['nim' => 'C1234567890'])->save();
    $path = surveyWorkbook($this, [surveyClaim(['L' => 'Kelompok/Tim', 'V' => 'Anggota Dua (C2234567890)'])]);
    app(ImportAchievementSurveyAction::class)->execute($admin, $path, true);
    app(AchievementStudentIdentity::class)->confirm($admin, $student);
    $record = Achievement::sole();
    $original = $record->participants()->where('nim', 'C2234567890')->sole()->getAttributes();
    $student->forceFill(['nim' => 'C2234567890'])->save();
    $payload = achievementPayload($student);
    $payload['entry_token'] = $record->entry_token;
    $payload['revision'] = $record->revision;
    $payload['participation_id'] = $record->participation_id;
    $payload['participants'] = $record->participants->map->only(['nim', 'name', 'study_program'])->all();
    expect(fn () => app(SaveAchievementAction::class)->execute($student, $payload, $record))->toThrow(ValidationException::class)
        ->and($record->participants()->where('nim', 'C2234567890')->sole()->getAttributes())->toBe($original);
});

it('preserves approved score snapshots when a student is linked after verification', function (bool $closed) {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $student->forceFill(['nim' => 'C1234567890'])->save();
    $policy = AchievementPointPolicy::create(['version' => 1, 'name' => 'Approved matrix', 'status' => 'ACTIVE', 'effective_on' => '2025-01-01', 'group_method' => 'FULL']);
    $policy->rules()->create(['level_code' => 'NATIONAL', 'rank_code' => 'SECOND', 'points' => 240]);
    $period = AchievementAcademicYear::create(['name' => '2025', 'starts_on' => '2025-01-01', 'ends_on' => '2025-12-31', 'policy_id' => $policy->id, 'score_generation' => 0]);
    $path = surveyWorkbook($this, [surveyClaim()]);
    app(ImportAchievementSurveyAction::class)->execute($admin, $path, true);
    $record = Achievement::sole();
    $data = achievementPayload();
    $data['entry_token'] = $record->entry_token;
    $data['revision'] = $record->revision;
    $data['year'] = 2025;
    $data['activity_date'] = '2025-05-14';
    $data['participants'] = $record->participants->map->only(['nim', 'name', 'study_program'])->all();
    $data['rank_id'] = $record->rank_id;
    app(SaveAchievementAction::class)->execute($admin, $data, $record);
    $record = achievementTransition($record->fresh(), $admin, 'verify');
    $scoring = app(AchievementScoring::class);
    $snapshot = AchievementScore::sole()->getAttributes();
    expect((int) $scoring->current()->sum('s.points_cents'))->toBe(24000);
    DB::table('achievement_academic_years')->where('id', $period->id)->update(['is_closed' => $closed]);
    app(AchievementStudentIdentity::class)->confirm($admin, $student);
    expect((int) $scoring->current()->sum('s.points_cents'))->toBe(24000)
        ->and((int) $scoring->current()->where('s.user_id', $student->id)->sum('s.points_cents'))->toBe(24000)
        ->and(AchievementScore::findOrFail($snapshot['id'])->getAttributes())->toBe($snapshot)
        ->and($record->verifications()->count())->toBe(1);
})->with([false, true]);

it('retains existing content and skips the same claim in a separately exported workbook', function () {
    $admin = achievementActor('super_admin');
    $path = surveyWorkbook($this, [surveyClaim()]);
    $action = app(ImportAchievementSurveyAction::class);
    $action->execute($admin, $path, true);
    $record = Achievement::sole();
    $snapshot = $record->getAttributes();
    $second = surveyWorkbook($this, [surveyClaim(['A' => '46111', 'P' => 'https://example.org/another-certificate'])]);
    $result = $action->execute($admin, $second, true);
    expect($result['skipped'])->toBe(1)->and(Achievement::count())->toBe(1)
        ->and($record->fresh()->getAttributes())->toBe($snapshot)
        ->and(DB::table('achievement_survey_imports')->count())->toBe(2)
        ->and(DB::table('achievement_survey_rows')->count())->toBe(2);
});

it('retains linked team members when a student completes an imported record', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $student->forceFill(['nim' => 'C1234567890'])->save();
    $path = surveyWorkbook($this, [surveyClaim(['L' => 'Kelompok/Tim', 'V' => 'Anggota Dua (C2234567890)'])]);
    app(ImportAchievementSurveyAction::class)->execute($admin, $path, true);
    app(AchievementStudentIdentity::class)->confirm($admin, $student);
    $record = Achievement::sole();
    $payload = achievementPayload($student);
    $payload['entry_token'] = $record->entry_token;
    $payload['revision'] = $record->revision;
    expect(fn () => app(SaveAchievementAction::class)->execute($student, $payload, $record))->toThrow(ValidationException::class)
        ->and($record->participants()->count())->toBe(2);
    $this->actingAs($student)->get(route('achievements.edit', $record))->assertOk()->assertSee('Data berasal dari kuesioner');
});

it('denies importing as a student and rolls back unsafe workbook formulas', function () {
    $student = achievementActor('mahasiswa');
    $path = surveyWorkbook($this, [surveyClaim()]);
    expect(fn () => app(ImportAchievementSurveyAction::class)->execute($student, $path, true))->toThrow(AuthorizationException::class);
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('<is>', '<f>1+1</f><is>', $xml));
    $zip->close();
    expect(fn () => app(ImportAchievementSurveyAction::class)->execute(achievementActor('super_admin'), $path, true))->toThrow(RuntimeException::class)
        ->and(Achievement::count())->toBe(0);
});

it('links a confirmed NIM on login and permits completing only the matching imported record', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $student->forceFill(['nim' => 'C1234567890'])->save();
    $other = achievementActor('mahasiswa');
    $path = surveyWorkbook($this, [surveyClaim()]);
    app(ImportAchievementSurveyAction::class)->execute($admin, $path, true);
    $record = Achievement::sole();
    Event::dispatch(new Login('web', $student, false));
    expect(Gate::forUser($student)->allows('view', $record))->toBeFalse();
    app(SaveUserAccountAction::class)->execute($admin, $student, ['name' => $student->name, 'email' => $student->email, 'nim' => $student->nim, 'phone' => null, 'is_active' => true]);
    Event::dispatch(new Login('web', $student->fresh(), false));
    $record->refresh();
    expect(Gate::forUser($student)->allows('update', $record))->toBeTrue()
        ->and(app(AchievementQuery::class)->records($student)->count())->toBe(1)
        ->and(Gate::forUser($other)->allows('view', $record))->toBeFalse();
    $payload = achievementPayload($student);
    $payload['entry_token'] = $record->entry_token;
    $payload['revision'] = $record->revision;
    app(SaveAchievementAction::class)->execute($student, $payload, $record);
    expect($record->fresh()->status)->toBe('PENDING')->and($record->fresh()->correction_required)->toBeFalse();
});

it('links after email verification and does not trust a changed self reported NIM', function () {
    $admin = achievementActor('super_admin');
    $student = achievementActor('mahasiswa');
    $student->forceFill(['nim' => 'C1234567890', 'email_verified_at' => null])->save();
    app(AchievementStudentIdentity::class)->confirm($admin, $student);
    $path = surveyWorkbook($this, [surveyClaim(), surveyClaim(['C' => 'C2234567890'])]);
    app(ImportAchievementSurveyAction::class)->execute($admin, $path, true);
    expect(DB::table('achievement_participants')->whereNotNull('user_id')->count())->toBe(0);
    $student->forceFill(['email_verified_at' => now()])->save();
    Event::dispatch(new Verified($student));
    expect(DB::table('achievement_participants')->where('user_id', $student->id)->count())->toBe(1);
    $student->forceFill(['nim' => 'C2234567890'])->save();
    Event::dispatch(new Login('web', $student, false));
    expect(DB::table('achievement_participants')->where('nim', 'C2234567890')->value('user_id'))->toBeNull();
});

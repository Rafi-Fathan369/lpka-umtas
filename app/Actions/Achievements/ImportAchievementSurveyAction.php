<?php

namespace App\Actions\Achievements;

use App\Models\Achievement;
use App\Models\AchievementOption;
use App\Models\User;
use App\Services\Achievements\AchievementInput;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementStudentIdentity;
use App\Services\Achievements\AchievementSurveyMapping;
use App\Services\Achievements\AchievementSurveyReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImportAchievementSurveyAction
{
    /** @return array{rows: int, unique: int, duplicates: int, created: int, skipped: int} */
    public function execute(User $actor, string $path, bool $apply = false): array
    {
        Gate::forUser($actor)->authorize('masters', Achievement::class);
        $rows = app(AchievementSurveyReader::class)->read($path);
        $mapped = app(AchievementSurveyMapping::class)->map($rows);
        $grouped = collect($mapped)->groupBy('fingerprint');
        $summary = ['rows' => count($mapped), 'unique' => $grouped->count(), 'duplicates' => count($mapped) - $grouped->count(), 'created' => 0, 'skipped' => 0];
        $sha = hash_file('sha256', $path);
        if (! is_string($sha)) {
            throw new RuntimeException('Checksum berkas tidak dapat dihitung.');
        }

        return DB::transaction(function () use ($actor, $path, $apply, $grouped, $summary, $sha): array {
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('masters', Achievement::class);
            app(AchievementScoring::class)->lock();
            $batch = DB::table('achievement_survey_imports')->where('sha256', $sha)->first();
            if ($apply && ! $batch) {
                $privatePath = 'achievement-imports/'.$sha.'.xlsx';
                $stream = fopen($path, 'rb');
                if ($stream === false) {
                    throw new RuntimeException('Berkas impor tidak dapat dibuka.');
                }
                try {
                    Storage::disk('submissions')->put($privatePath, $stream);
                } finally {
                    fclose($stream);
                }
                $batch = (object) ['id' => DB::table('achievement_survey_imports')->insertGetId(['sha256' => $sha, 'original_name' => basename($path), 'private_path' => $privatePath, 'actor_id' => $actor->id, 'created_at' => now()])];
            }
            foreach ($grouped as $fingerprint => $claims) {
                $claim = $claims->last();
                $previousId = DB::table('achievement_survey_rows')->where('fingerprint', $fingerprint)->value('achievement_id');
                $existing = $previousId ? Achievement::withTrashed()->whereKey($previousId)->firstOrFail() : $this->existing($claim);
                if ($existing) {
                    $summary['skipped']++;
                } else {
                    $summary['created']++;
                    if ($apply) {
                        $attributes = ['competition' => $claim['competition'], 'field' => '', 'organizer' => '', 'year' => $claim['year'], 'activity_date' => $claim['activity_date'],
                            'certificate_url' => $claim['certificate_url'], 'photo_url' => $claim['photo_url'], 'competition_url' => $claim['competition_url'],
                            'notes' => Str::limit($claims->map(fn ($row) => $row['notes'])->implode("\n\n---\n\n"), 4800),
                            'entry_token' => (string) Str::uuid(), 'source' => 'ADMIN', 'entered_by' => $actor->id, 'updated_by' => $actor->id,
                            'status' => 'PENDING', 'revision' => 1, 'correction_required' => true, 'survey_imported' => true, 'is_reported' => false];
                        foreach (AchievementInput::GROUPS as $group) {
                            $code = $claim[$group] ?? 'IMPORT_UNSPECIFIED';
                            if ($group === 'level' && $claims->pluck('level')->unique()->count() > 1) {
                                $code = 'IMPORT_UNSPECIFIED';
                            }
                            $option = AchievementOption::where('group', $group)->where('code', $code)->first();
                            if (! $option && $code === 'IMPORT_UNSPECIFIED') {
                                $option = AchievementOption::create(['group' => $group, 'code' => $code, 'name' => 'Belum dilengkapi (impor kuesioner)', 'classification' => null, 'is_active' => false, 'sort_order' => 999]);
                            }
                            if (! $option) {
                                throw new RuntimeException('Master prestasi belum tersedia: '.$group.'/'.$code);
                            }
                            $attributes[$group.'_id'] = $option->id;
                        }
                        $existing = Achievement::create($attributes);
                        $existing->participants()->createMany($claim['participants']);
                        if (filled($claim['adviser'])) {
                            $existing->advisers()->create(['key' => (string) Str::uuid(), 'name' => $claim['adviser'], 'identifier' => $claim['adviser_identifier']]);
                        }
                        app(AchievementScoring::class)->assign($existing);
                        app(TransitionAchievementAction::class)->history($existing, $actor, 'IMPORTED', 'Kuesioner belum lengkap; belum diverifikasi. Baris '.implode(', ', $claims->pluck('row')->all()).'.');
                    }
                }
                if ($apply && $existing) {
                    foreach ($claims as $row) {
                        DB::table('achievement_survey_rows')->insertOrIgnore(['import_id' => $batch->id, 'row_number' => $row['row'], 'achievement_id' => $existing->id, 'fingerprint' => $fingerprint, 'original_cells' => json_encode($row['raw'], JSON_THROW_ON_ERROR), 'created_at' => now()]);
                    }
                }
            }
            if ($apply) {
                foreach (User::whereIn('id', DB::table('achievement_student_identities')->select('user_id'))->get() as $student) {
                    app(AchievementStudentIdentity::class)->link($student);
                }
            }

            return $summary;
        });
    }

    /** Protect existing manually entered records as well as earlier import batches.
     * @param  array<string, mixed>  $claim
     */
    private function existing(array $claim): ?Achievement
    {
        $nims = array_column($claim['participants'], 'nim');
        sort($nims);
        $mapping = app(AchievementSurveyMapping::class);
        foreach (Achievement::withTrashed()->where('survey_imported', false)->where('year', $claim['year'])->whereHas('participants', fn ($q) => $q->whereIn('nim', $nims))->with(['participants', 'rank'])->get() as $record) {
            $members = $record->participants->pluck('nim')->sort()->values()->all();
            if ($members === $nims && $mapping->normalized($record->competition) === $mapping->normalized($claim['competition']) && $record->rank->code === $claim['rank']) {
                return $record;
            }
        }

        return null;
    }
}

<?php

namespace App\Actions\Achievements;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementFiles;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransitionAchievementAction
{
    public const OPERATIONS = ['verify', 'note', 'reopen', 'archive', 'restore', 'report'];

    /** @param array<string, mixed> $data */
    public function execute(Achievement $achievement, User $actor, string $operation, array $data): Achievement
    {
        return DB::transaction(function () use ($achievement, $actor, $operation, $data): Achievement {
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            $record = Achievement::lockForUpdate()->findOrFail($achievement->id);
            abort_unless(in_array($operation, self::OPERATIONS, true), 404);
            Gate::forUser($actor)->authorize(match ($operation) {
                'verify', 'note' => 'verify', 'report' => 'report', default => 'manage'
            }, $record);
            $data = Validator::make($data, ['revision' => ['required', 'integer'], 'reason' => [in_array($operation, ['note', 'reopen', 'archive', 'restore'], true) ? 'required' : 'nullable', 'string', 'max:5000'], 'confirmed' => ['required', 'accepted'], 'is_reported' => ['sometimes', 'boolean']])->validate();
            if ((int) $data['revision'] !== $record->revision) {
                throw ValidationException::withMessages(['revision' => 'Data sudah berubah. Muat ulang sebelum melanjutkan.']);
            }
            $values = ['updated_at' => now()];
            switch ($operation) {
                case 'verify':
                    foreach ($record->files()->where('is_current', true)->get() as $file) {
                        app(AchievementFiles::class)->verify($file);
                    }
                    $record->verifications()->create(['revision' => $record->revision, 'actor_id' => $actor->id, 'notes' => $data['reason'] ?? null, 'created_at' => now()]);
                    $values += ['status' => 'VERIFIED', 'verified_by' => $actor->id, 'verified_at' => now()];
                    break;
                case 'reopen':
                    abort_unless($record->status === 'VERIFIED' && $record->archived_at === null, 422);
                    $this->history($record, $actor, 'BEFORE_CORRECTION', $data['reason']);
                    $values += ['status' => 'PENDING', 'revision' => $record->revision + 1, 'verified_by' => null, 'verified_at' => null, 'is_reported' => false, 'reported_by' => null, 'reported_at' => null];
                    break;
                case 'archive':
                    abort_unless($record->archived_at === null, 422);
                    $values += ['archived_at' => now()];
                    break;
                case 'restore':
                    abort_unless($record->archived_at !== null, 422);
                    $values += ['archived_at' => null];
                    break;
                case 'report':
                    abort_unless($record->status === 'VERIFIED' && $record->archived_at === null, 422);
                    $reported = (bool) ($data['is_reported'] ?? false);
                    if ($reported === $record->is_reported) {
                        return $record;
                    }
                    $values += ['is_reported' => $reported, 'reported_by' => $reported ? $actor->id : null, 'reported_at' => $reported ? now() : null];
                    break;
            }
            $record->newQuery()->whereKey($record->id)->update($values);
            $record->refresh();
            $this->history($record, $actor, strtoupper($operation), $data['reason'] ?? null);

            return $record;
        });
    }

    public function history(Achievement $record, User $actor, string $event, ?string $reason = null): void
    {
        $record->load(['participants', 'advisers']);
        $snapshot = $record->only(['competition', 'field', 'organizer', 'level_id', 'category_id', 'rank_id', 'participation_id', 'format_id', 'university_count', 'year', 'activity_date', 'certificate_date', 'competition_url', 'certificate_url', 'photo_url', 'invitation_url', 'notes', 'owner_id', 'status', 'is_reported', 'verified_by', 'verified_at']);
        $snapshot['participants'] = $record->participants->map->only(['nim', 'name', 'study_program'])->all();
        $snapshot['advisers'] = $record->advisers->map->only(['key', 'name', 'identifier', 'assignment_url'])->all();
        $snapshot['file_ids'] = $record->files()->where('is_current', true)->pluck('id')->all();
        $record->histories()->create(['actor_id' => $actor->id, 'event' => $event, 'revision' => $record->revision, 'reason' => $reason, 'snapshot' => $snapshot, 'created_at' => now()]);
        app(AuditRecorder::class)->record('ACHIEVEMENT_CHANGED', $actor, $record, metadata: ['version' => $record->revision]);
    }
}

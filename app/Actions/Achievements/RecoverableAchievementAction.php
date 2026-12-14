<?php

namespace App\Actions\Achievements;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementScoring;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RecoverableAchievementAction
{
    /** @param array<string, mixed> $input */
    public function execute(Achievement $achievement, User $actor, string $operation, array $input): Achievement
    {
        return DB::transaction(function () use ($achievement, $actor, $operation, $input): Achievement {
            abort_unless(in_array($operation, ['delete', 'recover'], true), 404);
            $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $scoring = app(AchievementScoring::class);
            $scoring->lock();
            $record = Achievement::withTrashed()->whereKey($achievement->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize($operation, $record);
            $data = Validator::make($input, [
                'revision' => ['required', 'integer'], 'confirmed' => ['required', 'accepted'],
                'reason' => [$operation === 'recover' || $record->status === 'VERIFIED' ? 'required' : 'nullable', 'string', 'max:2000'],
            ])->validate();
            if ((int) $data['revision'] !== $record->revision) {
                throw ValidationException::withMessages(['revision' => 'Data sudah berubah. Muat ulang sebelum melanjutkan.']);
            }
            app(TransitionAchievementAction::class)->history($record, $actor, $operation === 'delete' ? 'BEFORE_DELETE' : 'BEFORE_RECOVER', $data['reason'] ?? null);
            $values = ['revision' => $record->revision + 1, 'updated_by' => $actor->id, 'updated_at' => now()];
            if ($operation === 'delete') {
                $values += ['deleted_at' => now(), 'deleted_by' => $actor->id, 'deletion_reason' => $data['reason'] ?? null];
            } else {
                // Deletion attribution remains in immutable history, not on the active row.
                $values += ['deleted_at' => null, 'deleted_by' => null, 'deletion_reason' => null, 'archived_at' => null];
            }
            Achievement::withTrashed()->whereKey($record->id)->update($values);
            $record->refresh();
            if ($operation === 'recover') {
                // New revision prevents stale snapshots from being resurrected. Closed years
                // are recalculated explicitly by this authorized, audited recovery action.
                $scoring->calculate($record, true);
            }
            app(TransitionAchievementAction::class)->history($record, $actor, strtoupper($operation), $data['reason'] ?? null);

            return $record;
        }, 3);
    }
}

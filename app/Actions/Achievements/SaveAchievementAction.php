<?php

namespace App\Actions\Achievements;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementFiles;
use App\Services\Achievements\AchievementInput;
use App\Services\Achievements\AchievementScoring;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveAchievementAction
{
    /** @param array<string, mixed> $input */
    public function execute(User $actor, array $input, ?Achievement $achievement = null): Achievement
    {
        if (is_string($input['entry_token'] ?? null)) {
            $input['entry_token'] = strtolower($input['entry_token']);
        }
        $written = [];
        try {
            return DB::transaction(function () use ($actor, $input, $achievement, &$written): Achievement {
                $actor = User::lockForUpdate()->findOrFail($actor->id);
                app(AchievementScoring::class)->lock();
                $record = $achievement ? Achievement::lockForUpdate()->findOrFail($achievement->id) : null;
                Gate::forUser($actor)->authorize($record ? 'update' : 'create', $record ?? Achievement::class);
                if (! $record && is_string($input['entry_token'] ?? null)) {
                    $previous = Achievement::where('entry_token', $input['entry_token'])->first();
                    if ($previous) {
                        abort_unless($previous->entered_by === $actor->id, 403);

                        return $previous;
                    }
                }
                $data = app(AchievementInput::class)->validate($input, $actor, $record);
                $files = app(AchievementFiles::class);
                $uploads = [];
                foreach (['certificate', 'photo', 'invitation'] as $slot) {
                    if (! empty($data[$slot.'_file'])) {
                        $uploads[$slot] = $data[$slot.'_file'];
                    }
                }
                foreach ($data['advisers'] ?? [] as $adviser) {
                    if (! empty($adviser['file'])) {
                        $uploads['adviser:'.$adviser['key']] = $adviser['file'];
                    }
                }
                foreach ($uploads as $slot => $upload) {
                    $files->validate($upload, $slot === 'photo');
                }
                if ($record) {
                    app(TransitionAchievementAction::class)->history($record, $actor, 'BEFORE_EDIT');
                }
                $attributes = Arr::only($data, AchievementInput::CONTENT);
                $attributes['owner_id'] = $data['owner_id'] ?? null;
                $attributes['updated_by'] = $actor->id;
                $attributes['correction_required'] = false;
                if ($record) {
                    $record->newQuery()->whereKey($record->id)->update([...$attributes, 'revision' => $record->revision + 1, 'updated_at' => now()]);
                    $record->refresh();
                } else {
                    $record = Achievement::create([...$attributes, 'entered_by' => $actor->id, 'source' => $actor->hasRole('mahasiswa') ? 'STUDENT' : 'ADMIN', 'entry_token' => $data['entry_token'], 'status' => 'PENDING', 'revision' => 1]);
                }
                // Previous content is retained in the immutable snapshot; evidence bytes are never removed.
                $record->participants()->delete();
                foreach ($data['participants'] as $participant) {
                    $record->participants()->create(Arr::only($participant, ['nim', 'name', 'study_program', 'user_id']));
                }
                $record->advisers()->delete();
                foreach ($data['advisers'] ?? [] as $adviser) {
                    $record->advisers()->create(Arr::only($adviser, ['key', 'identifier', 'name', 'assignment_url']));
                }
                $adviserSlots = array_map(fn (array $adviser): string => 'adviser:'.$adviser['key'], $data['advisers'] ?? []);
                $record->files()->where('slot', 'like', 'adviser:%')->whereNotIn('slot', $adviserSlots)->update(['is_current' => false]);
                foreach ($uploads as $slot => $upload) {
                    $files->store($record, $actor, $upload, $slot, $written);
                }
                app(AchievementScoring::class)->assign($record);
                app(TransitionAchievementAction::class)->history($record, $actor, $achievement ? 'UPDATED' : 'CREATED');

                return $record;
            });
        } catch (Throwable $exception) {
            foreach ($written as $path) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}

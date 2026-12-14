<?php

namespace App\Actions\Achievements;

use App\Models\Achievement;
use App\Models\AchievementOption;
use App\Models\User;
use App\Services\Achievements\AchievementInput;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SaveAchievementOptionAction
{
    public const CLASSIFICATIONS = ['level' => ['CITY', 'PROVINCE', 'NATIONAL', 'INTERNATIONAL'], 'category' => ['STEM', 'SSH', 'ART', 'SPORT', 'SPECIAL'], 'rank' => ['FIRST', 'SECOND', 'THIRD', 'HOPE', 'APPRECIATION', 'PARTICIPANT'], 'participation' => ['INDIVIDUAL', 'GROUP'], 'format' => ['OFFLINE', 'ONLINE']];

    /** @param array<string, mixed> $input */
    public function execute(User $actor, array $input, ?AchievementOption $option = null): AchievementOption
    {
        return DB::transaction(function () use ($actor, $input, $option): AchievementOption {
            $actor = User::lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('masters', Achievement::class);
            $record = $option ? AchievementOption::lockForUpdate()->findOrFail($option->id) : new AchievementOption;
            $rules = ['name' => ['required', 'string', 'max:160'], 'is_active' => ['required', 'boolean'], 'sort_order' => ['required', 'integer', 'min:0', 'max:10000']];
            if (! $record->exists) {
                $rules += ['group' => ['required', Rule::in(AchievementInput::GROUPS)], 'code' => ['required', 'regex:/^[A-Z][A-Z0-9_]{1,49}$/', Rule::unique('achievement_options')->where('group', $input['group'] ?? '')], 'classification' => ['required', Rule::in(array_merge(...array_values(self::CLASSIFICATIONS)))]];
            }
            $data = Validator::make($input, $rules)->validate();
            if (! $record->exists) {
                abort_unless(in_array($data['classification'], self::CLASSIFICATIONS[$data['group']], true), 422);
            }
            $record->fill($data)->save();
            app(AuditRecorder::class)->record('ACHIEVEMENT_MASTER_SAVED', $actor, $record, metadata: ['is_active' => $record->is_active]);

            return $record;
        });
    }
}

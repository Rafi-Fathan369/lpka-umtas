<?php

namespace App\Http\Requests\Ai;

use App\Http\Requests\Achievements\AchievementIndexRequest;
use App\Models\Achievement;
use Illuminate\Support\Facades\Gate;

class AiAchievementContextRequest extends AchievementIndexRequest
{
    use RejectsAiValidation;

    public function authorize(): bool
    {
        return Gate::allows('useAi') && Gate::allows('analyze', Achievement::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'sql' => ['prohibited'], 'tools' => ['prohibited'], 'system' => ['prohibited'],
            'api_key' => ['prohibited'], 'sources' => ['prohibited'], 'owner_id' => ['prohibited'], 'user_id' => ['prohibited'], 'division_id' => ['prohibited']];
    }
}

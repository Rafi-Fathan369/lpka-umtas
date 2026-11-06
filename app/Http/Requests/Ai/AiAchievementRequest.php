<?php

namespace App\Http\Requests\Ai;

use App\Services\Ai\AiLimits;
use Illuminate\Validation\Rule;

class AiAchievementRequest extends AiAchievementContextRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'question' => ['required', 'string', 'max:'.AiLimits::get('prompt_chars', 1000, 2000)],
            'feature' => ['required', Rule::in(['achievement_analysis'])]];
    }
}

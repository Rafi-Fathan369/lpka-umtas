<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AchievementIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Achievement::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['q' => ['nullable', 'string', 'max:100'], 'year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year], 'status' => ['nullable', Rule::in(['PENDING', 'VERIFIED'])], 'study_program' => ['nullable', 'string', 'max:160'], 'archived' => ['nullable', Rule::in(['0', '1'])], 'page' => ['nullable', 'integer', 'min:1', 'max:100000']];
        foreach (['level', 'category', 'rank', 'participation'] as $group) {
            $rules[$group.'_id'] = ['nullable', 'integer', Rule::exists('achievement_options', 'id')->where('group', $group)];
        }

        return $rules;
    }
}

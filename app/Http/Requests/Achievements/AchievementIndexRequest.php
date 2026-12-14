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

        return [...$rules, 'deleted' => ['nullable', Rule::in(['0', '1'])], 'academic_year_id' => ['nullable', 'integer', Rule::exists('achievement_academic_years', 'id')], 'correction_required' => ['nullable', 'boolean'], 'date_from' => ['nullable', 'date_format:Y-m-d'], 'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])]];
    }
}

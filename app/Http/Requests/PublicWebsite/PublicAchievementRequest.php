<?php

namespace App\Http\Requests\PublicWebsite;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicAchievementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['academic_year_id' => ['nullable', 'integer', Rule::exists('achievement_academic_years', 'id')],
            'prestasi_page' => ['nullable', 'integer', 'min:1', 'max:100000']];
    }
}

<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;

class SaveAchievementOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('masters', Achievement::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:160'], 'sort_order' => ['required', 'integer', 'min:0', 'max:10000'], 'is_active' => ['required', 'boolean'], 'group' => ['sometimes', 'string'], 'code' => ['sometimes', 'string'], 'classification' => ['sometimes', 'string']];
    }
}

<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievement;
use App\Services\Achievements\LeaderboardSettings;
use Illuminate\Foundation\Http\FormRequest;

class AchievementSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('masters', Achievement::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->route('operation') === 'save') {
            return LeaderboardSettings::rules();
        }

        return ['reason' => ['required', 'string', 'max:2000'], 'confirmed' => ['required', 'accepted']];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->route('operation') === 'save' ? $this->validated() : $this->all();
    }
}

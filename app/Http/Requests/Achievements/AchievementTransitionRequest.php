<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;

class AchievementTransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('achievement');

        return $record instanceof Achievement && ($this->user()?->can(match ($this->route('operation')) {
            'verify', 'note' => 'verify', 'report' => 'report', default => 'manage'
        }, $record) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['revision' => ['required', 'integer', 'min:1'], 'reason' => [in_array($this->route('operation'), ['note', 'reopen', 'archive', 'restore'], true) ? 'required' : 'nullable', 'string', 'max:5000'], 'confirmed' => ['required', 'accepted'], 'is_reported' => ['sometimes', 'boolean']];
    }
}

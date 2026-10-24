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
            'verify', 'note', 'link' => 'verify', 'reopen', 'report' => 'report', 'delete' => 'delete', 'recover' => 'recover', default => 'manage'
        }, $record) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if (in_array($this->route('operation'), ['delete', 'recover'], true)) {
            $record = $this->route('achievement');

            return ['revision' => ['required', 'integer', 'min:1'], 'confirmed' => ['required', 'accepted'], 'reason' => [$this->route('operation') === 'recover' || ($record instanceof Achievement && $record->status === 'VERIFIED') ? 'required' : 'nullable', 'string', 'max:2000']];
        }

        return ['revision' => ['required', 'integer', 'min:1'], 'reason' => [in_array($this->route('operation'), ['note', 'reopen', 'archive', 'restore', 'link'], true) ? 'required' : 'nullable', 'string', 'max:5000'], 'confirmed' => ['required', 'accepted'], 'is_reported' => ['sometimes', 'boolean'], 'participant_id' => ['sometimes', 'required', 'integer'], 'user_id' => ['sometimes', 'required', 'integer']];
    }
}

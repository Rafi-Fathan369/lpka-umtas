<?php

namespace App\Http\Requests\Achievements;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementInput;
use Illuminate\Foundation\Http\FormRequest;

class SaveAchievementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('achievement');

        return $this->user()?->can($record instanceof Achievement ? 'update' : 'create', $record ?? Achievement::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $actor = $this->user();
        abort_unless($actor instanceof User, 403);
        $record = $this->route('achievement');

        return app(AchievementInput::class)->validate($this->all(), $actor, $record instanceof Achievement ? $record : null);
    }
}

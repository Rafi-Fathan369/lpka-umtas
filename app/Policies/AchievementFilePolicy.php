<?php

namespace App\Policies;

use App\Models\AchievementFile;
use App\Models\User;

class AchievementFilePolicy
{
    public function view(User $user, AchievementFile $file): bool
    {
        return $user->can('view', $file->achievement);
    }
}

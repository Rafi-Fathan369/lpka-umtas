<?php

namespace App\Services\Achievements;

use App\Models\Division;
use App\Models\User;

class AchievementAccess
{
    public function role(User $user): ?string
    {
        if (! $user->canAccessApplication() || ! $user->hasVerifiedEmail() || $user->roles()->count() !== 1) {
            return null;
        }
        if ($user->hasRole('kepala_bagian')) {
            return $user->can('review-division-submission') && Division::active()->where('code', 'PMB')->whereKey($user->division_id)->exists() ? 'pmb' : null;
        }
        if ($user->hasRole('super_admin') && $user->can('manage-settings')) {
            return 'admin';
        }
        if ($user->hasRole('kepala_lpka') && $user->can('view-system-report')) {
            return 'head';
        }
        if ($user->hasRole('mahasiswa') && $user->can('view-submission')) {
            return 'student';
        }

        return null;
    }
}

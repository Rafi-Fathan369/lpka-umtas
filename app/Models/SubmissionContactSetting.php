<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionContactSetting extends Model
{
    protected $guarded = ['id'];

    public static function canManage(User $actor): bool
    {
        return $actor->canAccessApplication() && $actor->hasVerifiedEmail() && $actor->hasRole('super_admin')
            && ! $actor->hasAnyRole(['mahasiswa', 'kepala_bagian', 'kepala_lpka'])
            && $actor->can('view-submission') && $actor->can('verify-submission') && $actor->can('manage-settings');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

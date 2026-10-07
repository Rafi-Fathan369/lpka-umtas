<?php

namespace App\Services\Reporting;

use App\Models\User;

class ReportAccess
{
    public function internal(User $user): bool
    {
        return $user->canAccessApplication() && ! $user->hasRole('mahasiswa') && $user->hasAnyRole(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    }

    public function divisionScoped(User $user): bool
    {
        return $user->hasRole('kepala_bagian');
    }

    public function administrator(User $user): bool
    {
        return $this->internal($user) && ! $this->divisionScoped($user) && $user->hasRole('super_admin');
    }

    public function archives(User $user): bool
    {
        return $this->internal($user) && $user->can($this->divisionScoped($user) ? 'view-own-report-archive' : 'view-all-report-archive');
    }

    public function reporting(User $user): bool
    {
        return $this->internal($user) && $user->can('view-system-report');
    }
}

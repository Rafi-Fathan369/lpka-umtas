<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Reporting\ReportAccess;

class AuditLogPolicy
{
    public function __construct(private ReportAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->administrator($user) && $user->can('manage-settings');
    }
}

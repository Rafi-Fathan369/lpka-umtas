<?php

namespace App\Policies;

use App\Models\ReportType;
use App\Models\User;
use App\Services\Reporting\ReportAccess;

class ReportTypePolicy
{
    public function __construct(private ReportAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->administrator($user) && $user->can('manage-settings');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ReportType $type): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ReportType $type): bool
    {
        return false;
    }
}

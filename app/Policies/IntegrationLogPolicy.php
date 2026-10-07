<?php

namespace App\Policies;

use App\Models\IntegrationLog;
use App\Models\User;
use App\Services\Integrations\IntegrationAccess;

class IntegrationLogPolicy
{
    public function __construct(private IntegrationAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->administer($user);
    }

    public function view(User $user, IntegrationLog $log): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, IntegrationLog $log): bool
    {
        return false;
    }

    public function delete(User $user, IntegrationLog $log): bool
    {
        return false;
    }
}

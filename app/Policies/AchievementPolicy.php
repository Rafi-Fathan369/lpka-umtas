<?php

namespace App\Policies;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Achievements\AchievementAccess;

class AchievementPolicy
{
    public function __construct(private AchievementAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->role($user) !== null;
    }

    public function view(User $user, Achievement $achievement): bool
    {
        $role = $this->access->role($user);

        return $role !== null && ($role !== 'student' || $achievement->owner_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->access->role($user) === 'admin' || ($this->access->role($user) === 'student' && $user->can('create-submission'));
    }

    public function update(User $user, Achievement $achievement): bool
    {
        return $achievement->status === 'PENDING' && $achievement->archived_at === null && $this->create($user) && $this->view($user, $achievement);
    }

    public function verify(User $user, Achievement $achievement): bool
    {
        return $this->access->role($user) === 'pmb' && $achievement->archived_at === null && $achievement->status === 'PENDING';
    }

    public function manage(User $user, Achievement $achievement): bool
    {
        return $this->access->role($user) === 'admin';
    }

    public function report(User $user): bool
    {
        return in_array($this->access->role($user), ['admin', 'pmb'], true);
    }

    public function masters(User $user): bool
    {
        return $this->access->role($user) === 'admin';
    }
}

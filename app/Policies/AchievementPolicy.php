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

    public function analyze(User $user): bool
    {
        return $this->viewAny($user) && $user->can('useAi');
    }

    public function view(User $user, Achievement $achievement): bool
    {
        $role = $this->access->role($user);

        if ($achievement->trashed()) {
            return $this->viewDeleted($user);
        }

        return $role !== null && ($role !== 'student' || $achievement->owner_id === $user->id || $achievement->participants()->where('user_id', $user->id)->exists());
    }

    public function create(User $user): bool
    {
        return $this->access->role($user) === 'admin' || ($this->access->role($user) === 'student' && $user->can('create-submission'));
    }

    public function update(User $user, Achievement $achievement): bool
    {
        return ! $achievement->trashed() && $achievement->status === 'PENDING' && $achievement->archived_at === null && $this->create($user)
            && ($this->access->role($user) === 'admin' || $achievement->owner_id === $user->id
                || ($achievement->survey_imported && $achievement->participants()->where('user_id', $user->id)->exists()));
    }

    public function verify(User $user, Achievement $achievement): bool
    {
        return ! $achievement->trashed() && in_array($this->access->role($user), ['admin', 'pmb'], true) && $achievement->archived_at === null && $achievement->status === 'PENDING';
    }

    public function manage(User $user, Achievement $achievement): bool
    {
        return ! $achievement->trashed() && $this->access->role($user) === 'admin';
    }

    public function viewDeleted(User $user): bool
    {
        return in_array($this->access->role($user), ['admin', 'pmb'], true);
    }

    public function delete(User $user, Achievement $achievement): bool
    {
        return ! $achievement->trashed() && $this->viewDeleted($user);
    }

    public function recover(User $user, Achievement $achievement): bool
    {
        return $achievement->trashed() && $this->viewDeleted($user);
    }

    public function report(User $user): bool
    {
        return in_array($this->access->role($user), ['admin', 'pmb'], true);
    }

    public function recap(User $user): bool
    {
        return in_array($this->access->role($user), ['admin', 'pmb', 'head'], true);
    }

    public function masters(User $user): bool
    {
        return $this->access->role($user) === 'admin';
    }
}

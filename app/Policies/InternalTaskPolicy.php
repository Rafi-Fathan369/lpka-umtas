<?php

namespace App\Policies;

use App\Enums\InternalTaskStatus as Status;
use App\Models\InternalTask;
use App\Models\User;

class InternalTaskPolicy
{
    public function reviewer(User $user): bool
    {
        return $this->active($user) && $user->hasRole('kepala_lpka') && $user->can('approve-head-submission');
    }

    public function staff(User $user): bool
    {
        return $this->active($user) && $user->hasRole('super_admin') && ! $user->hasRole('kepala_lpka') && $user->can('verify-submission');
    }

    private function active(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasVerifiedEmail() && ! $user->hasAnyRole(['mahasiswa', 'kepala_bagian']) && $user->can('view-submission');
    }

    public function viewAny(User $user): bool
    {
        return $this->reviewer($user) || $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->reviewer($user);
    }

    public function view(User $user, InternalTask $task): bool
    {
        return ($this->reviewer($user) && $task->issued_by === $user->id) || ($this->staff($user) && $task->assigned_to === $user->id);
    }

    private function assigned(User $user, InternalTask $task): bool
    {
        return $this->staff($user) && $task->assigned_to === $user->id;
    }

    private function issued(User $user, InternalTask $task): bool
    {
        return $this->reviewer($user) && $task->issued_by === $user->id && $task->assigned_to !== $user->id;
    }

    public function start(User $user, InternalTask $task): bool
    {
        return $this->assigned($user, $task) && $task->status === Status::ASSIGNED;
    }

    public function upload(User $user, InternalTask $task): bool
    {
        return $this->assigned($user, $task) && in_array($task->status, [Status::IN_PROGRESS, Status::REVISION_REQUIRED], true);
    }

    public function submit(User $user, InternalTask $task): bool
    {
        return $this->upload($user, $task);
    }

    public function revision(User $user, InternalTask $task): bool
    {
        return $this->issued($user, $task) && $task->status === Status::SUBMITTED_FOR_REVIEW;
    }

    public function approve(User $user, InternalTask $task): bool
    {
        return $this->revision($user, $task);
    }

    public function deliver(User $user, InternalTask $task): bool
    {
        return $this->assigned($user, $task) && $task->status === Status::APPROVED;
    }

    public function complete(User $user, InternalTask $task): bool
    {
        return $this->assigned($user, $task) && $task->status === Status::DELIVERED;
    }
}

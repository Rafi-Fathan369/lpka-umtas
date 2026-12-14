<?php

namespace App\Policies;

use App\Enums\AgendaVisibility;
use App\Models\Agenda;
use App\Models\User;

class AgendaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication() && ! $user->hasRole('mahasiswa') && $user->can('view-submission')
            && $user->hasAnyRole(['super_admin', 'kepala_bagian', 'kepala_lpka']);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && ($this->administrator($user) || $user->hasAnyRole(['kepala_bagian', 'kepala_lpka']));
    }

    public function administrator(User $user): bool
    {
        return $this->viewAny($user) && $user->hasRole('super_admin') && ! $user->hasRole('kepala_bagian') && $user->can('manage-settings');
    }

    public function manageScope(User $user, ?int $divisionId): bool
    {
        if (! $this->create($user)) {
            return false;
        }
        if ($user->hasRole('kepala_bagian')) {
            return $divisionId !== null && $divisionId === $user->division_id;
        }

        return $this->administrator($user) || ($user->hasRole('kepala_lpka') && $divisionId === null);
    }

    public function publish(User $user, Agenda $agenda): bool
    {
        return $this->administrator($user) && ! $agenda->trashed();
    }

    public function view(?User $user, Agenda $agenda): bool
    {
        if ($agenda->isPublished()) {
            return true;
        }
        if (! $user || ! $this->viewAny($user) || $agenda->trashed()) {
            return false;
        }
        if ($this->administrator($user) || $this->manageScope($user, $agenda->division_id)) {
            return true;
        }
        if (! $agenda->is_active || $agenda->visibility !== AgendaVisibility::INTERNAL) {
            return false;
        }

        return $user->hasRole('kepala_bagian') ? $agenda->division_id !== null && $agenda->division_id === $user->division_id : $user->hasRole('kepala_lpka');
    }

    public function update(User $user, Agenda $agenda): bool
    {
        return ! $agenda->trashed() && $this->manageScope($user, $agenda->division_id);
    }

    public function delete(User $user, Agenda $agenda): bool
    {
        return $this->administrator($user) && $this->update($user, $agenda) && ! $agenda->is_active && ! $agenda->fileVersions()->exists();
    }
}

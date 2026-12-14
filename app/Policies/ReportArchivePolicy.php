<?php

namespace App\Policies;

use App\Models\ReportArchive;
use App\Models\User;
use App\Services\Reporting\ReportAccess;

class ReportArchivePolicy
{
    public function __construct(private ReportAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->archives($user);
    }

    public function view(User $user, ReportArchive $archive): bool
    {
        return $this->viewAny($user) && (! $this->access->divisionScoped($user) || $archive->division_id === $user->division_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can('upload-report-archive');
    }

    public function update(User $user, ReportArchive $archive): bool
    {
        return $this->view($user, $archive) && $this->manageScope($user, $archive->division_id);
    }

    public function manageScope(User $user, ?int $divisionId): bool
    {
        if (! $this->create($user)) {
            return false;
        }
        if ($this->access->divisionScoped($user)) {
            return $divisionId !== null && $divisionId === $user->division_id;
        }

        return $this->access->administrator($user) || ($user->hasRole('kepala_lpka') && $divisionId === null);
    }

    public function delete(User $user, ReportArchive $archive): bool
    {
        return false;
    }
}

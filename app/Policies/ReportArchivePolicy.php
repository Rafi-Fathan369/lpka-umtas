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
        return $this->access->administrator($user) && $user->can('upload-report-archive');
    }

    public function update(User $user, ReportArchive $archive): bool
    {
        return $this->view($user, $archive) && $this->create($user);
    }

    public function delete(User $user, ReportArchive $archive): bool
    {
        return false;
    }
}

<?php

namespace App\Policies;

use App\Models\ReportArchiveFileVersion;
use App\Models\User;

class ReportArchiveFileVersionPolicy
{
    public function __construct(private ReportArchivePolicy $archives) {}

    public function download(User $user, ReportArchiveFileVersion $file): bool
    {
        return $this->archives->view($user, $file->reportArchive);
    }
}

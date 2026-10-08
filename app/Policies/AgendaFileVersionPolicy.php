<?php

namespace App\Policies;

use App\Models\AgendaFileVersion;
use App\Models\User;

class AgendaFileVersionPolicy
{
    public function download(User $user, AgendaFileVersion $file): bool
    {
        $policy = app(AgendaPolicy::class);
        $agenda = $file->agenda;
        if (! $agenda || ! $policy->viewAny($user) || ! $policy->view($user, $agenda)) {
            return false;
        }
        if ($user->hasRole('kepala_bagian') && ($agenda->division_id === null || $agenda->division_id !== $user->division_id)) {
            return $this->publicDownload(null, $file);
        }

        return true;
    }

    public function publicDownload(?User $user, AgendaFileVersion $file): bool
    {
        return $file->is_current && $file->agenda?->isPublished() && $file->agenda->attachment_is_public;
    }
}

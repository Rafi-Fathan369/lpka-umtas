<?php

namespace App\Policies;

use App\Models\InternalTaskFileVersion;
use App\Models\User;

class InternalTaskFileVersionPolicy
{
    public function download(User $user, InternalTaskFileVersion $file): bool
    {
        return app(InternalTaskPolicy::class)->view($user, $file->task);
    }
}

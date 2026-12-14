<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AdminAccountGuard
{
    public const ROLES = ['mahasiswa', 'super_admin', 'kepala_bagian', 'kepala_lpka'];

    // All administrative account/role mutations take this shared lock first.
    public function lockSubject(User $actor, int $subjectId): User
    {
        [$freshActor, $subject] = $this->lockRecords($actor, $subjectId);
        abort_unless($freshActor->hasVerifiedEmail(), 403);
        Gate::forUser($freshActor)->authorize('update', $subject);

        return $subject;
    }

    public function lockSelf(User $actor): User
    {
        return $this->lockRecords($actor, $actor->id)[1];
    }

    /** @return array{User, User} */
    private function lockRecords(User $actor, int $subjectId): array
    {
        Role::where('name', 'super_admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
        $users = User::where(fn ($query) => $query->whereIn('id', [$actor->id, $subjectId])
            ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'super_admin')->where('guard_name', 'web')))
            ->orderBy('id')->lockForUpdate()->get();
        $freshActor = $users->firstWhere('id', $actor->id);
        $subject = $users->firstWhere('id', $subjectId);
        abort_unless($freshActor instanceof User && $subject instanceof User, 403);

        return [$freshActor, $subject];
    }

    public function protectLastAdministrator(User $subject, bool $willBeActive, bool $willBeVerified, bool $willBeAdmin): void
    {
        if (! $subject->hasRole('super_admin') || ($willBeActive && $willBeVerified && $willBeAdmin)) {
            return;
        }
        $others = User::role('super_admin')->whereKeyNot($subject->id)->where('is_active', true)->whereNotNull('email_verified_at')->get();
        if (! $others->contains(fn (User $user) => Gate::forUser($user)->allows('viewAny', User::class))) {
            throw ValidationException::withMessages(['account' => 'Pertahankan setidaknya satu Super Admin aktif, terverifikasi, dan memiliki izin mengelola pengguna.']);
        }
    }
}

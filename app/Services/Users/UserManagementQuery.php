<?php

namespace App\Services\Users;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class UserManagementQuery
{
    /** @return array<string, int> */
    public function roleCounts(User $actor): array
    {
        Gate::forUser($actor)->authorize('viewAny', User::class);

        return Role::where('guard_name', 'web')->whereIn('name', AdminAccountGuard::ROLES)
            ->withCount('users')->get()->mapWithKeys(fn ($role) => [$role->name => (int) $role->users_count])->all();
    }

    /** @param array<string, mixed> $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function execute(User $actor, array $filters): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', User::class);
        $query = User::select(['id', 'name', 'email', 'nim', 'phone', 'division_id', 'is_active', 'email_verified_at', 'created_at', 'deleted_at'])
            ->addSelect(['last_login_at' => AuditLog::selectRaw('MAX(created_at)')->where('event', 'LOGIN')->whereColumn('actor_user_id', 'users.id')])
            ->withCasts(['last_login_at' => 'datetime'])->with(['roles:id,name', 'division:id,name,code']);
        if (! empty($filters['q'])) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn (Builder $q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (! empty($filters['role'])) {
            $query->role($filters['role']);
        }
        if (! empty($filters['division_id'])) {
            $query->where('division_id', $filters['division_id']);
        }
        if (($filters['status'] ?? '') === 'deleted') {
            $query->onlyTrashed();
        } elseif (! empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        if (($filters['verified'] ?? '') === 'yes') {
            $query->whereNotNull('email_verified_at');
        } elseif (($filters['verified'] ?? '') === 'no') {
            $query->whereNull('email_verified_at');
        }

        return $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
    }
}

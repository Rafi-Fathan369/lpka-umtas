<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AuditQuery
{
    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(User $user, array $filters): array
    {
        Gate::forUser($user)->authorize('viewAny', AuditLog::class);
        $query = AuditLog::query();
        foreach (['event', 'actor_user_id', 'subject_type', 'division_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to'].' 23:59:59');
        }

        return ['logs' => $query->with(['actor:id,name', 'division:id,name'])->latest('created_at')->latest('id')->paginate(30)->withQueryString(),
            'filters' => $filters, 'events' => AuditRecorder::EVENTS, 'divisions' => Division::orderBy('name')->get(['id', 'name'])];
    }
}

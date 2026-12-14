<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['integration', 'operation', 'direction', 'status', 'idempotency_key', 'subject_type', 'subject_id', 'requested_by', 'attempt_count', 'started_at', 'finished_at', 'reserved_until', 'error_code', 'metadata'])]
class IntegrationLog extends Model
{
    protected $casts = ['metadata' => 'array', 'attempt_count' => 'integer', 'started_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime', 'reserved_until' => 'immutable_datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Log integrasi tidak dapat dihapus.'));
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }
}

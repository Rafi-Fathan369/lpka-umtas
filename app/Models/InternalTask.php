<?php

namespace App\Models;

use App\Enums\InternalTaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * @property InternalTaskStatus $status
 * @property int $issued_by
 * @property int $assigned_to
 * @property int|null $review_file_id
 * @property int|null $approved_file_id
 */
#[Fillable(['title', 'instructions', 'destination_office', 'deadline'])]
class InternalTask extends Model
{
    protected $attributes = ['status' => 'ASSIGNED'];

    protected function casts(): array
    {
        return ['issued_by' => 'integer', 'assigned_to' => 'integer', 'review_file_id' => 'integer', 'approved_file_id' => 'integer', 'status' => InternalTaskStatus::class, 'deadline' => 'immutable_date', 'approved_at' => 'immutable_datetime', 'delivered_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Gunakan aksi transisi tugas yang berwenang.'));
        static::deleting(fn () => throw new LogicException('Tugas dan riwayat harus dipertahankan.'));
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    /** @return HasMany<InternalTaskFileVersion, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(InternalTaskFileVersion::class)->orderByDesc('id');
    }

    /** @return HasMany<InternalTaskHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(InternalTaskHistory::class)->orderByDesc('id');
    }

    /** @return BelongsTo<InternalTaskFileVersion, $this> */
    public function approvedFile(): BelongsTo
    {
        return $this->belongsTo(InternalTaskFileVersion::class, 'approved_file_id');
    }

    /** @return HasOne<OutgoingDocumentEntry, $this> */
    public function outgoingEntry(): HasOne
    {
        return $this->hasOne(OutgoingDocumentEntry::class);
    }
}

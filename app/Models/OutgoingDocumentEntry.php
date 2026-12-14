<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['internal_task_id', 'approved_file_id', 'created_at'])]
class OutgoingDocumentEntry extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Referensi surat keluar tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Referensi surat keluar harus dipertahankan.'));
    }

    /** @return BelongsTo<InternalTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(InternalTask::class, 'internal_task_id');
    }

    /** @return BelongsTo<InternalTaskFileVersion, $this> */
    public function approvedFile(): BelongsTo
    {
        return $this->belongsTo(InternalTaskFileVersion::class, 'approved_file_id');
    }
}

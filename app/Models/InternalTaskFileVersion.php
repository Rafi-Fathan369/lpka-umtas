<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['kind', 'original_name', 'stored_name', 'file_path', 'mime_type', 'file_size', 'sha256', 'version', 'is_current'])]
class InternalTaskFileVersion extends Model
{
    protected $hidden = ['file_path', 'stored_name', 'sha256'];

    protected function casts(): array
    {
        return ['internal_task_id' => 'integer', 'file_size' => 'integer', 'version' => 'integer', 'is_current' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Versi dokumen tugas tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Versi dokumen tugas harus dipertahankan.'));
    }

    /** @return BelongsTo<InternalTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(InternalTask::class, 'internal_task_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}

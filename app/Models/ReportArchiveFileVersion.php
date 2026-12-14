<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['original_name', 'stored_name', 'file_path', 'mime_type', 'file_size', 'version', 'is_current'])]
class ReportArchiveFileVersion extends Model
{
    protected function casts(): array
    {
        return ['is_current' => 'boolean', 'version' => 'integer', 'file_size' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Versi arsip tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Versi arsip tidak dapat dihapus.'));
    }

    /** @return BelongsTo<ReportArchive, $this> */
    public function reportArchive(): BelongsTo
    {
        return $this->belongsTo(ReportArchive::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}

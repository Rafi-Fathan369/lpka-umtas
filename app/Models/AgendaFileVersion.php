<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $agenda_id
 * @property int $version
 * @property bool $is_current
 * @property string $original_name
 * @property string $file_path
 * @property int $file_size
 * @property-read Agenda|null $agenda
 */
#[Fillable(['uploaded_by', 'original_name', 'stored_name', 'file_path', 'mime_type', 'file_size', 'version', 'is_current'])]
class AgendaFileVersion extends Model
{
    protected function casts(): array
    {
        return ['agenda_id' => 'integer', 'version' => 'integer', 'file_size' => 'integer', 'is_current' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Versi lampiran tidak dapat diubah melalui model.'));
        static::deleting(fn () => throw new LogicException('Riwayat lampiran harus dipertahankan.'));
    }

    /** @return BelongsTo<Agenda, $this> */
    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}

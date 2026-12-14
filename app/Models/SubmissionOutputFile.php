<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $submission_id
 * @property string $file_path
 * @property string $original_name
 * @property string $document_number
 * @property CarbonImmutable $document_date
 * @property int $version
 * @property bool $is_current
 * @property bool $is_released
 * @property-read Submission $submission
 */
#[Fillable(['uploaded_by', 'output_code', 'document_number', 'document_date', 'original_name', 'stored_name', 'file_path', 'mime_type', 'file_size', 'version', 'is_current', 'is_released'])]
class SubmissionOutputFile extends Model
{
    protected function casts(): array
    {
        return ['submission_id' => 'integer', 'version' => 'integer', 'is_current' => 'boolean', 'is_released' => 'boolean', 'file_size' => 'integer', 'document_date' => 'immutable_date'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Versi dokumen terbit tidak dapat diubah melalui model.'));
        static::deleting(fn () => throw new LogicException('Versi dokumen terbit harus dipertahankan.'));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}

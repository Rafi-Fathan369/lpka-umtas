<?php

namespace App\Models;

use Database\Factories\SubmissionFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $submission_id
 * @property int $service_requirement_id
 * @property string $original_name
 * @property string $file_path
 * @property string $mime_type
 * @property int $version
 * @property bool $is_current
 * @property-read Submission $submission
 */
#[Fillable(['uploaded_by', 'service_requirement_id', 'document_category', 'original_name', 'stored_name', 'file_path', 'mime_type', 'file_size', 'version', 'is_current'])]
class SubmissionFile extends Model
{
    /** @use HasFactory<SubmissionFileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['version' => 'integer', 'is_current' => 'boolean', 'file_size' => 'integer'];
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

    /** @return BelongsTo<ServiceRequirement, $this> */
    public function serviceRequirement(): BelongsTo
    {
        return $this->belongsTo(ServiceRequirement::class);
    }

    /** @return HasOne<SubmissionDocumentEndorsement, $this> */
    public function latestEndorsement(): HasOne
    {
        return $this->hasOne(SubmissionDocumentEndorsement::class)->latestOfMany();
    }
}

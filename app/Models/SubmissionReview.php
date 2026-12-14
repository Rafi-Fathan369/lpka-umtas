<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class SubmissionReview extends Model
{
    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Review terkirim tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Review harus dipertahankan.'));
    }

    protected function casts(): array
    {
        return ['meeting_at' => 'immutable_datetime', 'hardcopy_copies' => 'integer', 'reviewer_id' => 'integer', 'submission_id' => 'integer', 'submission_file_id' => 'integer'];
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<SubmissionFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class, 'submission_file_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id')->withTrashed();
    }

    /** @return HasMany<SubmissionPdfAnnotation, $this> */
    public function annotations(): HasMany
    {
        return $this->hasMany(SubmissionPdfAnnotation::class);
    }
}

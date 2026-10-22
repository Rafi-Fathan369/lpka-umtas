<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SubmissionPdfAnnotation extends Model
{
    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['geometry' => 'array', 'page' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Anotasi terkirim tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Anotasi terkirim harus dipertahankan.'));
    }

    /** @return BelongsTo<SubmissionReview, $this> */
    public function review(): BelongsTo
    {
        return $this->belongsTo(SubmissionReview::class, 'submission_review_id');
    }
}

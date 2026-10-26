<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SubmissionDocumentEndorsement extends Model
{
    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['placements' => 'array', 'created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Salinan bertanda tangan harus dipertahankan.'));
        static::deleting(fn () => throw new LogicException('Salinan bertanda tangan harus dipertahankan.'));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<SubmissionDocumentEndorsement, $this> */
    public function sourceEndorsement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_endorsement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_id')->withTrashed();
    }
}

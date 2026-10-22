<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionAdminFollowUp extends Model
{
    protected $guarded = ['id'];

    public const OPERATIONAL_STATUSES = ['PENDING' => 'Menunggu', 'IN_PROGRESS' => 'Dikerjakan', 'DONE' => 'Selesai'];

    public const STATUSES = self::OPERATIONAL_STATUSES + ['PRINTED' => 'Sudah dicetak', 'WAITING_PHYSICAL_SIGNATURE' => 'Menunggu tanda tangan fisik', 'PHYSICAL_HANDLED' => 'Dokumen fisik ditangani'];

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<SubmissionReview, $this> */
    public function review(): BelongsTo
    {
        return $this->belongsTo(SubmissionReview::class, 'submission_review_id');
    }
}

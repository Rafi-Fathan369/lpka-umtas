<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_requirement_id', 'submission_file_id'])]
class SubmissionRevisionRequirement extends Model
{
    /** @return BelongsTo<SubmissionApproval, $this> */
    public function approval(): BelongsTo
    {
        return $this->belongsTo(SubmissionApproval::class, 'approval_id');
    }

    /** @return BelongsTo<ServiceRequirement, $this> */
    public function serviceRequirement(): BelongsTo
    {
        return $this->belongsTo(ServiceRequirement::class);
    }

    /** @return BelongsTo<SubmissionFile, $this> */
    public function submissionFile(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class);
    }
}

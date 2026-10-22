<?php

namespace App\Models;

use Database\Factories\SubmissionApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $submission_id
 * @property int $workflow_step_id
 * @property int|null $approver_id
 * @property string $decision
 * @property string|null $notes
 * @property Carbon $decided_at
 */
#[Fillable(['workflow_step_id', 'approver_id', 'decision', 'notes', 'decided_at'])]
class SubmissionApproval extends Model
{
    /** @use HasFactory<SubmissionApprovalFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['decided_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Keputusan pengajuan tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Keputusan pengajuan tidak dapat dihapus.'));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<ServiceWorkflowStep, $this> */
    public function workflowStep(): BelongsTo
    {
        return $this->belongsTo(ServiceWorkflowStep::class, 'workflow_step_id');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id')->withTrashed();
    }

    /** @return HasMany<SubmissionRevisionRequirement, $this> */
    public function revisionRequirements(): HasMany
    {
        return $this->hasMany(SubmissionRevisionRequirement::class, 'approval_id');
    }
}

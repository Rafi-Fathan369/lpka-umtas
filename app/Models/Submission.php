<?php

namespace App\Models;

use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int $service_type_id
 * @property int $division_id
 * @property string $tracking_code
 * @property string $status
 * @property string $title
 * @property string|null $description
 * @property bool $is_confidential
 * @property string|null $guest_email
 * @property string|null $guest_nim
 * @property string|null $guest_name
 * @property string|null $guest_phone
 * @property-read ServiceType $serviceType
 * @property int|null $current_workflow_step_id
 * @property-read ServiceWorkflowStep|null $currentWorkflowStep
 */
#[Fillable(['user_id', 'service_type_id', 'division_id', 'tracking_code', 'title', 'description', 'is_confidential', 'status', 'submitted_at', 'completed_at', 'current_workflow_step_id', 'guest_name', 'guest_nim', 'guest_study_program', 'guest_faculty', 'guest_email', 'guest_phone'])]
class Submission extends Model
{
    /** @use HasFactory<SubmissionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'division_id' => 'integer', 'is_confidential' => 'boolean', 'submitted_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime'];
    }

    public function confidential(): bool
    {
        return $this->is_confidential || $this->serviceType->is_confidential;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ServiceType, $this> */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /** @return BelongsTo<Division, $this> */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /** @return BelongsTo<ServiceWorkflowStep, $this> */
    public function currentWorkflowStep(): BelongsTo
    {
        return $this->belongsTo(ServiceWorkflowStep::class);
    }

    /** @return HasMany<SubmissionFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class)->orderBy('service_requirement_id')->orderByDesc('version');
    }

    /** @return HasMany<SubmissionHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(SubmissionHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<SubmissionComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(SubmissionComment::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<SubmissionApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(SubmissionApproval::class)->orderBy('decided_at')->orderBy('id');
    }
}

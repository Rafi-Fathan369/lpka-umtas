<?php

namespace App\Models;

use App\Enums\ServiceFormProfile;
use App\Enums\ServiceSubmissionMethod;
use App\Enums\SubmissionLetterType;
use Carbon\CarbonImmutable;
use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int $service_type_id
 * @property int|null $division_id
 * @property string $tracking_code
 * @property string $status
 * @property bool $requires_letter_type
 * @property SubmissionLetterType|null $letter_type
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
 * @property ServiceFormProfile $form_profile
 * @property ServiceSubmissionMethod $submission_method
 * @property int|null $ormawa_id
 * @property string|null $submitter_type
 * @property string|null $submitter_label
 * @property CarbonImmutable|null $activity_date
 * @property-read Ormawa|null $ormawa
 * @property-read User|null $user
 * @property-read LetterDetail|null $letterDetail
 */
#[Fillable(['user_id', 'service_type_id', 'division_id', 'tracking_code', 'title', 'description', 'is_confidential', 'status', 'submitted_at', 'completed_at', 'current_workflow_step_id', 'guest_name', 'guest_nim', 'guest_study_program', 'guest_faculty', 'guest_email', 'guest_phone', 'form_profile', 'submission_method', 'activity_date', 'ormawa_id', 'submitter_type', 'submitter_label', 'planned_end_date', 'activity_location', 'proposer_category', 'proposer_name', 'requires_letter_type', 'letter_type'])]
class Submission extends Model
{
    /** @use HasFactory<SubmissionFactory> */
    use HasFactory;

    protected $attributes = ['requires_letter_type' => false, 'form_profile' => ServiceFormProfile::STANDARD->value, 'submission_method' => ServiceSubmissionMethod::INTERNAL->value];

    protected static function booted(): void
    {
        static::updating(function (Submission $submission): void {
            if ($submission->isDirty('requires_letter_type') || ($submission->getRawOriginal('status') !== 'DRAFT' && $submission->isDirty('letter_type'))) {
                throw ValidationException::withMessages(['letter_type' => 'Jenis surat pada pengajuan terkirim harus dipertahankan.']);
            }
            if ($submission->isLetter() && $submission->isDirty(['tracking_code', 'user_id', 'service_type_id', 'division_id', 'title', 'description', 'guest_name', 'guest_nim', 'guest_email', 'guest_phone', 'ormawa_id', 'submitter_label'])) {
                throw ValidationException::withMessages(['letter' => 'Identitas, isi, dan kode surat yang diterima harus dipertahankan.']);
            }
            if ($submission->isDirty(['form_profile', 'submission_method']) || ($submission->getRawOriginal('status') !== 'DRAFT' && $submission->isDirty(['activity_date', 'ormawa_id', 'submitter_type', 'submitter_label', 'planned_end_date', 'activity_location', 'proposer_category', 'proposer_name']))) {
                throw ValidationException::withMessages(['form_profile' => 'Profil dan metadata pengajuan terkirim harus dipertahankan.']);
            }
        });
    }

    public function isLetter(): bool
    {
        return $this->form_profile === ServiceFormProfile::CORRESPONDENCE;
    }

    /** @return HasOne<SubmissionComment, $this> */
    public function latestApplicantComment(): HasOne
    {
        return $this->hasOne(SubmissionComment::class)->ofMany(['id' => 'max'], fn (Builder $query) => $query->where('visibility', 'APPLICANT'));
    }

    /** @param Builder<Submission> $query */
    public function scopeOperational(Builder $query): void
    {
        // A later service-channel change must never hide existing internal submissions.
        $query->where('submissions.submission_method', 'INTERNAL');
    }

    /** @return HasOne<LetterDetail, $this> */
    public function letterDetail(): HasOne
    {
        return $this->hasOne(LetterDetail::class);
    }

    protected function casts(): array
    {
        return ['requires_letter_type' => 'boolean', 'letter_type' => SubmissionLetterType::class, 'proposal_v5' => 'boolean', 'proposal_direct_allowed' => 'boolean', 'proposal_division_allowed' => 'boolean', 'review_epoch' => 'integer', 'user_id' => 'integer', 'division_id' => 'integer', 'is_confidential' => 'boolean', 'submitted_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime', 'form_profile' => ServiceFormProfile::class, 'submission_method' => ServiceSubmissionMethod::class, 'ormawa_id' => 'integer', 'activity_date' => 'immutable_date'];
    }

    /** @return BelongsTo<Ormawa, $this> */
    public function ormawa(): BelongsTo
    {
        return $this->belongsTo(Ormawa::class);
    }

    /** @return HasMany<SubmissionOutputFile, $this> */
    public function outputFiles(): HasMany
    {
        return $this->hasMany(SubmissionOutputFile::class)->orderByDesc('version');
    }

    public function confidential(): bool
    {
        return $this->is_confidential || $this->serviceType->is_confidential;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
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

    /** @return HasMany<SubmissionReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(SubmissionReview::class);
    }

    /** @return HasMany<SubmissionDocumentEndorsement, $this> */
    public function endorsements(): HasMany
    {
        return $this->hasMany(SubmissionDocumentEndorsement::class);
    }

    /** @return HasMany<SubmissionApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(SubmissionApproval::class)->orderBy('decided_at')->orderBy('id');
    }
}

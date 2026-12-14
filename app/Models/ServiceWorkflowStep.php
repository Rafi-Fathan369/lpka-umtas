<?php

namespace App\Models;

use App\Enums\ServiceFormProfile;
use App\Models\Concerns\LogsServiceConfigurationChanges;
use Database\Factories\ServiceWorkflowStepFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $service_type_id
 * @property int $step_order
 * @property string $role_key
 * @property string $name
 * @property string|null $description
 * @property bool $is_required
 * @property-read ServiceType $serviceType
 */
#[Fillable(['step_order', 'role_key', 'name', 'description', 'is_required'])]
class ServiceWorkflowStep extends Model
{
    protected static function booted(): void
    {
        static::saving(function (ServiceWorkflowStep $step): void {
            if ($step->serviceType->submissions()->where('proposal_v5', true)->exists() && (! $step->exists || $step->isDirty(['role_key', 'step_order', 'is_required']))) {
                throw ValidationException::withMessages(['workflow' => 'Workflow sudah direferensikan Proposal V5. Pertahankan tahap, urutan dan kewenangan historis.']);
            }
            if ($step->role_key === 'kepala_bagian' && $step->serviceType->division_id === null) {
                throw ValidationException::withMessages(['role_key' => 'Tetapkan bagian layanan sebelum menambahkan tahap Kepala Bagian.']);
            }
            if ($step->serviceType->form_profile === ServiceFormProfile::CORRESPONDENCE) {
                throw ValidationException::withMessages(['role_key' => 'Persuratan memakai verifikasi dan disposisi, bukan tahap persetujuan layanan.']);
            }
        });
        static::deleting(function (ServiceWorkflowStep $step): void {
            if ($step->serviceType->submissions()->where('proposal_v5', true)->exists()) {
                throw ValidationException::withMessages(['workflow' => 'Tahap Proposal V5 harus dipertahankan.']);
            }
        });
    }

    /** @use HasFactory<ServiceWorkflowStepFactory> */
    use HasFactory, LogsServiceConfigurationChanges;

    public const ROLES = ['super_admin', 'kepala_bagian', 'kepala_lpka'];

    protected $attributes = ['step_order' => 1, 'role_key' => 'super_admin', 'is_required' => true];

    protected function casts(): array
    {
        return ['step_order' => 'integer', 'is_required' => 'boolean'];
    }

    /** @return BelongsTo<ServiceType, $this> */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /** @return HasMany<Submission, $this> */
    public function currentSubmissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'current_workflow_step_id');
    }

    /** @return HasMany<SubmissionApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(SubmissionApproval::class, 'workflow_step_id');
    }
}

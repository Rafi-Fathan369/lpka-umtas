<?php

namespace App\Models;

use App\Enums\ServiceFormProfile;
use App\Enums\ServiceSubmissionMethod;
use App\Models\Concerns\LogsServiceConfigurationChanges;
use App\Rules\SafeExternalServiceUrl;
use App\Services\Submissions\SubmissionProfileRules;
use Carbon\CarbonImmutable;
use Database\Factories\ServiceTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * @property int $id
 * @property int|null $division_id
 * @property string $code
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $allow_guest
 * @property bool $is_confidential
 * @property bool $is_active
 * @property bool $collect_letter_type
 * @property bool $requires_complete_profile
 * @property string|null $photo_path
 * @property string|null $photo_alt
 * @property int $photo_x
 * @property int $photo_y
 * @property int $photo_shade
 * @property ServiceSubmissionMethod $submission_method
 * @property string|null $external_url
 * @property string|null $external_cta_label
 * @property ServiceFormProfile $form_profile
 * @property bool $is_public
 * @property CarbonImmutable|null $archived_at
 * @property-read Division|null $division
 * @property bool $proposal_lpj_enabled
 * @property int|null $lpj_service_type_id
 * @property int $lpj_deadline_days
 */
#[Fillable(['division_id', 'code', 'name', 'slug', 'description', 'allow_guest', 'is_confidential', 'is_active', 'is_public', 'archived_at', 'submission_method', 'external_url', 'external_cta_label', 'form_profile', 'proposal_lpj_enabled', 'lpj_service_type_id', 'lpj_deadline_days', 'requires_complete_profile', 'collect_letter_type'])]
class ServiceType extends Model
{
    /** @use HasFactory<ServiceTypeFactory> */
    use HasFactory, LogsServiceConfigurationChanges;

    protected $attributes = ['collect_letter_type' => false, 'allow_guest' => false, 'is_confidential' => false, 'is_active' => true, 'is_public' => true, 'submission_method' => ServiceSubmissionMethod::INTERNAL->value, 'form_profile' => ServiceFormProfile::STANDARD->value];

    protected static function booted(): void
    {
        static::saving(function (ServiceType $service): void {
            if ($service->collect_letter_type && ($service->form_profile !== ServiceFormProfile::STANDARD || ! $service->acceptsInternalSubmissions())) {
                throw ValidationException::withMessages(['collect_letter_type' => 'Pilihan jenis surat hanya untuk formulir pengajuan umum internal.']);
            }
            if ($service->archived_at !== null && $service->is_active) {
                throw ValidationException::withMessages(['is_active' => 'Pulihkan arsip melalui tindakan reaktivasi setelah konfigurasi valid.']);
            }
            if ($service->division_id === null && ($service->is_confidential || ($service->acceptsInternalSubmissions() && $service->exists && $service->workflowSteps()->where('role_key', 'kepala_bagian')->exists()))) {
                throw ValidationException::withMessages(['division_id' => 'Layanan rahasia atau tahap Kepala Bagian memerlukan bagian penanggung jawab.']);
            }
            Validator::make($service->getAttributes(), [
                'submission_method' => ['required', Rule::enum(ServiceSubmissionMethod::class)],
                'form_profile' => ['required', Rule::enum(ServiceFormProfile::class)],
                'external_url' => [Rule::requiredIf($service->is_active && $service->submission_method === ServiceSubmissionMethod::EXTERNAL_LINK), 'nullable', new SafeExternalServiceUrl],
                'external_cta_label' => ['nullable', 'string', 'max:100'],
            ])->validate();
            if ($service->form_profile === ServiceFormProfile::ORMAWA_SK && $service->submission_method === ServiceSubmissionMethod::INTERNAL
                && ($service->allow_guest || ! $service->acceptsInternalSubmissions())) {
                throw ValidationException::withMessages(['form_profile' => 'Pengajuan SK internal memerlukan akun mahasiswa.']);
            }
            if ($service->form_profile === ServiceFormProfile::CORRESPONDENCE && $service->submission_method === ServiceSubmissionMethod::INTERNAL) {
                if (! $service->acceptsInternalSubmissions() || ! $service->allow_guest || $service->is_confidential || ($service->exists && $service->workflowSteps()->exists())) {
                    throw ValidationException::withMessages(['form_profile' => 'Persuratan memerlukan INTERNAL, akses tamu, tidak rahasia, dan tanpa tahap persetujuan layanan.']);
                }
                if ($service->is_active && ServiceType::where('form_profile', 'CORRESPONDENCE')->where('is_active', true)->where('id', '!=', $service->getKey() ?? 0)->exists()) {
                    throw ValidationException::withMessages(['form_profile' => 'Hanya satu layanan persuratan boleh aktif. Nonaktifkan layanan sebelumnya terlebih dahulu.']);
                }
            }
            if ($service->exists && $service->isDirty('form_profile') && $service->submissions()->exists()) {
                throw ValidationException::withMessages(['form_profile' => 'Profil tidak dapat diubah setelah memiliki pengajuan. Buat layanan baru.']);
            }
            if ($service->submission_method === ServiceSubmissionMethod::INTERNAL) {
                app(SubmissionProfileRules::class)->assertLpjRequirements($service, false);
            }
        });

        static::deleting(function (ServiceType $service): void {
            if (! $service->canSafelyDelete() || $service->requirements()->exists() || $service->workflowSteps()->exists()) {
                throw new LogicException('Layanan memiliki dependensi. Nonaktifkan atau arsipkan untuk mempertahankan riwayat.');
            }
        });
    }

    protected function casts(): array
    {
        return ['collect_letter_type' => 'boolean', 'requires_complete_profile' => 'boolean', 'proposal_lpj_enabled' => 'boolean', 'lpj_service_type_id' => 'integer', 'lpj_deadline_days' => 'integer', 'division_id' => 'integer', 'allow_guest' => 'boolean', 'is_confidential' => 'boolean', 'is_active' => 'boolean', 'is_public' => 'boolean', 'archived_at' => 'immutable_datetime', 'submission_method' => ServiceSubmissionMethod::class, 'form_profile' => ServiceFormProfile::class];
    }

    /** @return BelongsTo<Division, $this> */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /** @return HasMany<ServiceRequirement, $this> */
    public function requirements(): HasMany
    {
        return $this->hasMany(ServiceRequirement::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<Submission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /** @return HasMany<ServiceWorkflowStep, $this> */
    public function workflowSteps(): HasMany
    {
        return $this->hasMany(ServiceWorkflowStep::class)->orderBy('step_order');
    }

    /** @param Builder<ServiceType> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->whereNull('archived_at');
    }

    /** @param Builder<ServiceType> $query */
    public function scopeAvailable(Builder $query): void
    {
        $query->active()->where(fn (Builder $owner) => $owner->whereNull('division_id')->orWhereHas('division', fn (Builder $division) => $division->where('is_active', true)));
    }

    /** @param Builder<ServiceType> $query */
    public function scopePubliclyAvailable(Builder $query): void
    {
        $query->available()->where('is_public', true);
    }

    /** @param Builder<ServiceType> $query */
    public function scopeGuestEnabled(Builder $query): void
    {
        $query->publiclyAvailable()->internal()->where('form_profile', ServiceFormProfile::STANDARD->value)->where('allow_guest', true);
    }

    /** @param Builder<ServiceType> $query */
    public function scopeInternal(Builder $query): void
    {
        $query->where('submission_method', ServiceSubmissionMethod::INTERNAL->value)->where('achievement_register_enabled', false);
    }

    /** @param Builder<ServiceType> $query */
    public function scopeConfidential(Builder $query): void
    {
        $query->where('is_confidential', true);
    }

    public function isAvailable(): bool
    {
        return $this->is_active && $this->archived_at === null && ($this->division_id === null || $this->division()->where('is_active', true)->exists());
    }

    public function canSafelyDelete(): bool
    {
        return $this->exists && $this->deletionBlockReason() === null;
    }

    public function deletionBlockReason(): ?string
    {
        if ($this->submissions()->exists()) {
            return 'Layanan mempunyai pengajuan historis. Gunakan Nonaktifkan atau Arsipkan; riwayat tidak boleh dihapus.';
        }
        if (ServiceType::where('lpj_service_type_id', $this->id)->exists() || DB::table('proposal_follow_ups')->where('lpj_service_type_id', $this->id)->exists()) {
            return 'Layanan masih menjadi tujuan LPJ proposal. Pertahankan konfigurasi hubungan tersebut.';
        }
        if (KnowledgeSource::where('source_type', 'service')->where('source_id', $this->id)->exists()) {
            return 'Layanan masih direferensikan sumber pengetahuan. Nonaktifkan atau arsipkan layanan.';
        }
        if (SubmissionFile::whereIn('service_requirement_id', $this->requirements()->select('id'))->exists()
            || SubmissionRevisionRequirement::whereIn('service_requirement_id', $this->requirements()->select('id'))->exists()
            || SubmissionApproval::whereIn('workflow_step_id', $this->workflowSteps()->select('id'))->exists()
            || Submission::whereIn('current_workflow_step_id', $this->workflowSteps()->select('id'))->exists()) {
            return 'Persyaratan atau tahap layanan masih direferensikan riwayat pengajuan.';
        }

        return null;
    }

    public function publicDescription(): ?string
    {
        return blank($this->description) || preg_match('/^\s*Konfigurasi awal layanan\b/iu', $this->description ?? '') ? null : $this->description;
    }

    public function acceptsInternalSubmissions(): bool
    {
        return $this->submission_method === ServiceSubmissionMethod::INTERNAL && ! (bool) $this->getAttribute('achievement_register_enabled');
    }

    public function usesAchievementRegister(): bool
    {
        return (bool) $this->getAttribute('achievement_register_enabled') && ! $this->is_confidential
            && $this->division?->code === 'PMB';
    }

    public function externalSubmissionUrl(): ?string
    {
        return $this->submission_method === ServiceSubmissionMethod::EXTERNAL_LINK && SafeExternalServiceUrl::isSafe($this->external_url)
            ? $this->external_url : null;
    }
}

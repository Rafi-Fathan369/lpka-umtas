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
 * @property ServiceSubmissionMethod $submission_method
 * @property string|null $external_url
 * @property string|null $external_cta_label
 * @property ServiceFormProfile $form_profile
 * @property bool $is_public
 * @property CarbonImmutable|null $archived_at
 * @property-read Division|null $division
 */
#[Fillable(['division_id', 'code', 'name', 'slug', 'description', 'allow_guest', 'is_confidential', 'is_active', 'is_public', 'archived_at', 'submission_method', 'external_url', 'external_cta_label', 'form_profile'])]
class ServiceType extends Model
{
    /** @use HasFactory<ServiceTypeFactory> */
    use HasFactory, LogsServiceConfigurationChanges;

    protected $attributes = ['allow_guest' => false, 'is_confidential' => false, 'is_active' => true, 'is_public' => true, 'submission_method' => ServiceSubmissionMethod::INTERNAL->value, 'form_profile' => ServiceFormProfile::STANDARD->value];

    protected static function booted(): void
    {
        static::saving(function (ServiceType $service): void {
            if ($service->archived_at !== null && $service->is_active) {
                throw ValidationException::withMessages(['is_active' => 'Pulihkan arsip melalui tindakan reaktivasi setelah konfigurasi valid.']);
            }
            if ($service->division_id === null && ($service->is_confidential || ($service->exists && $service->workflowSteps()->where('role_key', 'kepala_bagian')->exists()))) {
                throw ValidationException::withMessages(['division_id' => 'Layanan rahasia atau tahap Kepala Bagian memerlukan bagian penanggung jawab.']);
            }
            Validator::make($service->getAttributes(), [
                'submission_method' => ['required', Rule::enum(ServiceSubmissionMethod::class)],
                'form_profile' => ['required', Rule::enum(ServiceFormProfile::class)],
                'external_url' => ['nullable', 'required_if:submission_method,'.ServiceSubmissionMethod::EXTERNAL_LINK->value, new SafeExternalServiceUrl],
                'external_cta_label' => ['nullable', 'string', 'max:100'],
            ])->validate();
            if (in_array($service->form_profile, [ServiceFormProfile::LPJ, ServiceFormProfile::ORMAWA_SK], true) && ($service->allow_guest || ! $service->acceptsInternalSubmissions())) {
                throw ValidationException::withMessages(['form_profile' => 'Profil LPJ/SK memerlukan jalur INTERNAL dan akun mahasiswa.']);
            }
            if ($service->form_profile === ServiceFormProfile::CORRESPONDENCE) {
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
            app(SubmissionProfileRules::class)->assertLpjRequirements($service, false);
        });

        static::deleting(function (ServiceType $service): void {
            if (! $service->canSafelyDelete()) {
                throw new LogicException('Layanan memiliki dependensi. Nonaktifkan atau arsipkan untuk mempertahankan riwayat.');
            }
        });
    }

    protected function casts(): array
    {
        return ['division_id' => 'integer', 'allow_guest' => 'boolean', 'is_confidential' => 'boolean', 'is_active' => 'boolean', 'is_public' => 'boolean', 'archived_at' => 'immutable_datetime', 'submission_method' => ServiceSubmissionMethod::class, 'form_profile' => ServiceFormProfile::class];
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
        $query->where('submission_method', ServiceSubmissionMethod::INTERNAL->value);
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
        return $this->exists && ! $this->submissions()->exists() && ! $this->requirements()->exists() && ! $this->workflowSteps()->exists()
            && ! KnowledgeSource::where('source_type', 'service')->where('source_id', $this->id)->exists();
    }

    public function publicDescription(): ?string
    {
        return blank($this->description) || preg_match('/^\s*Konfigurasi awal layanan\b/iu', $this->description ?? '') ? null : $this->description;
    }

    public function acceptsInternalSubmissions(): bool
    {
        return $this->submission_method === ServiceSubmissionMethod::INTERNAL;
    }

    public function externalSubmissionUrl(): ?string
    {
        return $this->submission_method === ServiceSubmissionMethod::EXTERNAL_LINK && SafeExternalServiceUrl::isSafe($this->external_url)
            ? $this->external_url : null;
    }
}

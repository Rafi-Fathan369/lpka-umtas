<?php

namespace App\Models;

use App\Enums\ServiceFormProfile;
use App\Models\Concerns\LogsServiceConfigurationChanges;
use Database\Factories\ServiceRequirementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $service_type_id
 * @property string $name
 * @property string $document_code
 * @property string|null $description
 * @property bool $is_required
 * @property array<int, string> $allowed_extensions
 * @property string $max_size_mb
 * @property int $sort_order
 * @property-read ServiceType $serviceType
 */
#[Fillable(['name', 'document_code', 'description', 'is_required', 'allowed_extensions', 'max_size_mb', 'sort_order'])]
class ServiceRequirement extends Model
{
    /** @use HasFactory<ServiceRequirementFactory> */
    use HasFactory, LogsServiceConfigurationChanges;

    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'zip'];

    protected $attributes = ['is_required' => true, 'allowed_extensions' => 'pdf', 'max_size_mb' => 10, 'sort_order' => 0];

    protected static function booted(): void
    {
        static::saving(function (ServiceRequirement $requirement): void {
            if (! $requirement->serviceType->acceptsInternalSubmissions() || ! in_array($requirement->serviceType->form_profile, [ServiceFormProfile::LPJ, ServiceFormProfile::CORRESPONDENCE], true)) {
                return;
            }
            if (! $requirement->is_required || $requirement->allowed_extensions !== ['pdf'] || (float) $requirement->max_size_mb <= 0 || (float) $requirement->max_size_mb > 20
                || $requirement->serviceType->requirements()->where('id', '!=', $requirement->getKey() ?? 0)->exists()) {
                throw ValidationException::withMessages(['allowed_extensions' => 'Profil ini hanya memiliki satu dokumen wajib PDF, maksimal 20 MB.']);
            }
        });
        static::deleting(function (ServiceRequirement $requirement): void {
            if (in_array($requirement->serviceType->form_profile, [ServiceFormProfile::LPJ, ServiceFormProfile::CORRESPONDENCE], true) && $requirement->serviceType->submissions()->exists()) {
                throw ValidationException::withMessages(['requirement' => 'Dokumen profil PDF yang telah digunakan harus dipertahankan.']);
            }
        });
    }

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'max_size_mb' => 'decimal:2', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<ServiceType, $this> */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /** @return HasMany<SubmissionFile, $this> */
    public function submissionFiles(): HasMany
    {
        return $this->hasMany(SubmissionFile::class);
    }

    /** @return Attribute<array<int, string>, array<int, string>> */
    protected function allowedExtensions(): Attribute
    {
        // Extension tokens are a scalar allowlist, not relational entities or JSON.
        return Attribute::make(
            get: fn (string $value): array => explode(',', $value),
            set: fn (array $value): string => implode(',', $value),
        );
    }
}

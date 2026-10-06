<?php

namespace App\Models;

use App\Models\Concerns\LogsServiceConfigurationChanges;
use Database\Factories\ServiceTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property int $division_id
 * @property string $code
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $allow_guest
 * @property bool $is_confidential
 * @property bool $is_active
 * @property-read Division $division
 */
#[Fillable(['division_id', 'code', 'name', 'slug', 'description', 'allow_guest', 'is_confidential', 'is_active'])]
class ServiceType extends Model
{
    /** @use HasFactory<ServiceTypeFactory> */
    use HasFactory, LogsServiceConfigurationChanges;

    protected $attributes = ['allow_guest' => false, 'is_confidential' => false, 'is_active' => true];

    protected static function booted(): void
    {
        static::deleting(function (): void {
            throw new LogicException('Layanan tidak boleh dihapus. Nonaktifkan layanan untuk mempertahankan konfigurasi dan riwayat.');
        });
    }

    protected function casts(): array
    {
        return ['division_id' => 'integer', 'allow_guest' => 'boolean', 'is_confidential' => 'boolean', 'is_active' => 'boolean'];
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
        $query->where('is_active', true);
    }

    /** @param Builder<ServiceType> $query */
    public function scopeAvailable(Builder $query): void
    {
        $query->active()->whereHas('division', fn (Builder $division) => $division->where('is_active', true));
    }

    /** @param Builder<ServiceType> $query */
    public function scopeGuestEnabled(Builder $query): void
    {
        $query->available()->where('allow_guest', true);
    }

    /** @param Builder<ServiceType> $query */
    public function scopeConfidential(Builder $query): void
    {
        $query->where('is_confidential', true);
    }

    public function isAvailable(): bool
    {
        return $this->is_active && $this->division()->where('is_active', true)->exists();
    }
}

<?php

namespace App\Models;

use Database\Factories\DivisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $duties
 * @property string|null $hero_image
 * @property string|null $hero_alt
 * @property bool $is_active
 */
#[Fillable(['code', 'name', 'slug', 'description', 'duties', 'hero_image', 'hero_alt', 'is_active'])]
class Division extends Model
{
    /** @return HasMany<ReportArchive, $this> */
    public function reportArchives(): HasMany
    {
        return $this->hasMany(ReportArchive::class);
    }

    /** @use HasFactory<DivisionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<ServiceType, $this> */
    public function serviceTypes(): HasMany
    {
        return $this->hasMany(ServiceType::class);
    }

    /** @return HasMany<Submission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /** @param Builder<Division> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}

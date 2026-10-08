<?php

namespace App\Models;

use App\Enums\OrmawaCategory;
use App\Rules\SafeInstagramUrl;
use Database\Factories\OrmawaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property string|null $abbreviation
 * @property string $slug
 * @property OrmawaCategory $category
 * @property string|null $logo
 * @property string|null $logo_alt
 * @property string|null $description
 * @property string|null $instagram_url
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['name', 'abbreviation', 'slug', 'category', 'logo', 'logo_alt', 'description', 'instagram_url', 'is_active', 'sort_order'])]
class Ormawa extends Model
{
    /** @use HasFactory<OrmawaFactory> */
    use HasFactory;

    protected $attributes = ['is_active' => false, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['category' => OrmawaCategory::class, 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Ormawa $ormawa): void {
            if (! $ormawa->exists && ! $ormawa->getAttribute('slug')) {
                $ormawa->slug = self::availableSlug($ormawa->name);
            }
            Validator::make($ormawa->getAttributes(), [
                'name' => ['required', 'string', 'max:255'],
                'abbreviation' => ['nullable', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('ormawas', 'slug')->ignore($ormawa->getKey())],
                'category' => ['required', Rule::enum(OrmawaCategory::class)],
                'logo_alt' => ['nullable', 'required_with:logo', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:50000'],
                'instagram_url' => ['nullable', new SafeInstagramUrl],
                'is_active' => ['required', 'boolean'], 'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            ])->validate();
        });
        static::deleting(function (): void {
            throw new LogicException('Nonaktifkan ORMAWA untuk mempertahankan data organisasi.');
        });
    }

    public static function availableSlug(string $name): string
    {
        $base = substr(Str::slug($name), 0, 240);
        $base = rtrim($base, '-') ?: 'ormawa';
        $slug = $base;
        $suffix = 2;
        while (self::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @param Builder<Ormawa> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param Builder<Ormawa> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name')->orderBy('id');
    }

    public function publicInstagramUrl(): ?string
    {
        return SafeInstagramUrl::isSafe($this->instagram_url) ? $this->instagram_url : null;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'content', 'meta_description', 'is_active', 'goals', 'role_content', 'activities', 'functions', 'programs', 'banner_image', 'banner_alt', 'banner_x', 'banner_y'])]
class Page extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'banner_x' => 'integer', 'banner_y' => 'integer'];
    }

    /** @param Builder<Page> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true);
    }
}

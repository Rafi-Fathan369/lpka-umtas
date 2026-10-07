<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'url', 'icon', 'description', 'sort_order', 'is_active'])]
class QuickLink extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @param Builder<QuickLink> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('url')->where(fn (Builder $links) => $links->where('url', 'like', 'https://%')->orWhere('url', 'like', 'http://%'));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['uploaded_by', 'title', 'slug', 'description', 'category', 'original_name', 'stored_name', 'file_path', 'mime_type', 'file_size', 'is_active', 'published_at'])]
class Download extends Model
{
    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'published_at' => 'immutable_datetime', 'file_size' => 'integer'];
    }

    use SoftDeletes;

    /** @param Builder<Download> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}

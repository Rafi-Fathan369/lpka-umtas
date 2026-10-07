<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable(['source_type', 'source_id', 'title', 'visibility', 'is_active', 'checksum', 'index_status', 'indexed_at'])]
class KnowledgeSource extends Model
{
    protected $casts = ['is_active' => 'boolean', 'source_id' => 'integer', 'indexed_at' => 'immutable_datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Nonaktifkan sumber pengetahuan untuk mempertahankan riwayat.'));
    }

    /** @return HasMany<KnowledgeChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class)->orderBy('chunk_index');
    }
}

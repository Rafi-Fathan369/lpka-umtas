<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

#[Fillable(['user_id', 'feature', 'provider', 'model', 'status', 'input_units', 'output_units', 'duration_ms', 'source_count', 'error_code'])]
class AiUsageLog extends Model
{
    public $timestamps = false;

    protected $casts = ['created_at' => 'immutable_datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log penggunaan AI tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Log penggunaan AI tidak dapat dihapus.'));
    }
}

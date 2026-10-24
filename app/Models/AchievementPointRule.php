<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * @property string $rank_code
 * @property string $level_code
 * @property int $points
 */
class AchievementPointRule extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['points' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Aturan poin diubah melalui draft kebijakan.'));
        static::deleting(fn () => throw new LogicException('Aturan historis dipertahankan.'));
    }
}

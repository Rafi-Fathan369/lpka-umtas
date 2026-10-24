<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property int $version
 * @property int $revision
 * @property string $name
 * @property string $status
 * @property string|null $group_method
 * @property CarbonImmutable $effective_on
 * @property CarbonImmutable|null $activated_at
 */
class AchievementPointPolicy extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['effective_on' => 'immutable_date', 'activated_at' => 'immutable_datetime', 'revision' => 'integer', 'version' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Gunakan tindakan kebijakan poin terotorisasi.'));
        static::deleting(fn () => throw new LogicException('Versi kebijakan poin harus dipertahankan.'));
    }

    /** @return HasMany<AchievementPointRule, $this> */
    public function rules(): HasMany
    {
        return $this->hasMany(AchievementPointRule::class, 'policy_id');
    }
}

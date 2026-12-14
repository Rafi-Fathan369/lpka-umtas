<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property int $revision
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property bool $is_active
 * @property bool $is_closed
 * @property bool $student_publication
 * @property bool $public_publication
 * @property string $identity_mode
 * @property string $public_identity_mode
 * @property int|null $policy_id
 * @property int $score_generation
 * @property-read AchievementPointPolicy|null $policy
 */
class AchievementAcademicYear extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'is_active' => 'boolean', 'is_closed' => 'boolean', 'student_publication' => 'boolean', 'public_publication' => 'boolean', 'revision' => 'integer', 'policy_id' => 'integer', 'score_generation' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Gunakan pengaturan periode terotorisasi.'));
        static::deleting(fn () => throw new LogicException('Periode historis harus dipertahankan.'));
    }

    /** @return BelongsTo<AchievementPointPolicy, $this> */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(AchievementPointPolicy::class, 'policy_id');
    }
}

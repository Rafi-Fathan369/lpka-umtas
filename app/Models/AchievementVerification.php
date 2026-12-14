<?php

namespace App\Models;

use App\Models\Concerns\ImmutableAchievementRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $revision
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 * @property-read User|null $actor
 */
class AchievementVerification extends Model
{
    use ImmutableAchievementRecord;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }
}

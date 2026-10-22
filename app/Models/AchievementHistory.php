<?php

namespace App\Models;

use App\Models\Concerns\ImmutableAchievementRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property string $event
 * @property string|null $reason
 * @property array<string, mixed> $snapshot
 * @property int $revision
 * @property CarbonImmutable $created_at
 * @property-read User|null $actor
 */
class AchievementHistory extends Model
{
    use ImmutableAchievementRecord;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'revision' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }
}

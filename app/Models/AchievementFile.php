<?php

namespace App\Models;

use App\Models\Concerns\ImmutableAchievementRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $achievement_id
 * @property string $slot
 * @property int $version
 * @property bool $is_current
 * @property string $file_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $file_size
 * @property string $sha256
 * @property-read Achievement $achievement
 */
class AchievementFile extends Model
{
    use ImmutableAchievementRecord;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['achievement_id' => 'integer', 'version' => 'integer', 'is_current' => 'boolean', 'file_size' => 'integer'];
    }

    /** @return BelongsTo<Achievement, $this> */
    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class)->withTrashed();
    }
}

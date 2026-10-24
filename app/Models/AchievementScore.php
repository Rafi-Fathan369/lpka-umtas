<?php

namespace App\Models;

use App\Models\Concerns\ImmutableAchievementRecord;
use Illuminate\Database\Eloquent\Model;

class AchievementScore extends Model
{
    use ImmutableAchievementRecord;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['points_cents' => 'integer', 'base_points' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}

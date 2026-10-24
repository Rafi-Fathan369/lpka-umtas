<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $nim
 * @property int|null $user_id
 * @property string $name
 * @property string $study_program
 */
class AchievementParticipant extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['user_id' => 'integer'];
    }
}

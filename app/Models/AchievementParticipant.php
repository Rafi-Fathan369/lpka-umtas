<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $nim
 * @property string $name
 * @property string $study_program
 */
class AchievementParticipant extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}

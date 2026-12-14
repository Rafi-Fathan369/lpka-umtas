<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $key
 * @property string $name
 * @property string|null $identifier
 * @property string|null $assignment_url
 */
class AchievementAdviser extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}

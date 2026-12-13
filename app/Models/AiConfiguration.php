<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $is_enabled
 * @property string $model
 * @property string $provider
 * @property string|null $api_key
 */
#[Fillable(['is_enabled', 'provider', 'model', 'api_key', 'updated_by'])]
class AiConfiguration extends Model
{
    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'api_key' => 'encrypted'];
    }
}

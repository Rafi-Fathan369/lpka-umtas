<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'institution_name', 'short_description', 'hero_image', 'hero_alt', 'email', 'phone', 'address', 'office_hours'])]
class PublicSiteSetting extends Model {}

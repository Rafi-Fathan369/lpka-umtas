<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

#[Fillable(['key', 'institution_name', 'short_description', 'hero_title', 'hero_image', 'hero_alt', 'email', 'phone', 'address', 'office_hours', 'greeting_name', 'greeting_position', 'greeting_content', 'greeting_photo', 'greeting_photo_alt', 'greeting_is_active', 'structure_image', 'structure_image_alt'])]
class PublicSiteSetting extends Model
{
    protected $attributes = ['greeting_is_active' => false];

    protected function casts(): array
    {
        return ['greeting_is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (PublicSiteSetting $setting): void {
            Validator::make($setting->getAttributes(), [
                'hero_title' => ['nullable', 'string', 'max:255'],
                'greeting_name' => ['nullable', Rule::requiredIf((bool) $setting->getAttribute('greeting_is_active')), 'string', 'max:255'],
                'greeting_position' => ['nullable', Rule::requiredIf((bool) $setting->getAttribute('greeting_is_active')), 'string', 'max:255'],
                'greeting_content' => ['nullable', Rule::requiredIf((bool) $setting->getAttribute('greeting_is_active')), 'string', 'max:50000'],
                'greeting_photo_alt' => ['nullable', 'required_with:greeting_photo', 'string', 'max:255'],
                'structure_image_alt' => ['nullable', 'required_with:structure_image', 'string', 'max:255'],
                'greeting_is_active' => ['required', 'boolean'],
            ])->validate();
        });
    }

    public function hasPublishedGreeting(): bool
    {
        return $this->getAttribute('greeting_is_active') && filled($this->getAttribute('greeting_name'))
            && filled($this->getAttribute('greeting_position')) && filled($this->getAttribute('greeting_content'));
    }
}

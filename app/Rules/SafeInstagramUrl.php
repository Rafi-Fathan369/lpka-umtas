<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeInstagramUrl implements ValidationRule
{
    public static function isSafe(mixed $value): bool
    {
        return is_string($value) && SafeExternalServiceUrl::isSafe($value)
            && in_array(strtolower((string) parse_url($value, PHP_URL_HOST)), ['instagram.com', 'www.instagram.com'], true)
            && in_array(parse_url($value, PHP_URL_PORT), [null, 443], true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isSafe($value)) {
            $fail('Gunakan URL HTTPS Instagram yang lengkap, tanpa kredensial atau karakter kontrol.');
        }
    }
}

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeExternalServiceUrl implements ValidationRule
{
    public static function isSafe(mixed $value): bool
    {
        if (! is_string($value) || strlen($value) > 2048
            || preg_match('/[\x00-\x20\x7f\\\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i', $value)
            || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($value);

        return is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https'
            && ! empty($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isSafe($value)) {
            $fail('Gunakan URL HTTPS yang lengkap, tanpa kredensial atau karakter kontrol.');
        }
    }
}

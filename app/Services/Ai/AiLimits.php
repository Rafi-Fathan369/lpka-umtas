<?php

namespace App\Services\Ai;

class AiLimits
{
    public static function get(string $key, int $default, int $ceiling): int
    {
        return max(1, min($ceiling, (int) config('ai.limits.'.$key, $default)));
    }
}

<?php

namespace App\Services\Achievements;

/** Display only: stored academic labels and integer score values remain unchanged. */
class PublicAchievementDisplay
{
    public static function year(string $name): string
    {
        if (preg_match('/\b(\d{4})\s*[\/\x{2013}-]\s*(\d{4})\b/u', $name, $years)) {
            return $years[1].'/'.$years[2];
        }

        return trim(preg_replace('/^(?:Tahun\s+Ajaran\s+)+/iu', '', $name) ?? $name);
    }

    public static function points(int $cents): string
    {
        $fraction = rtrim(str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT), '0');

        return number_format(intdiv($cents, 100), 0, ',', '.').($fraction !== '' ? ','.$fraction : '');
    }
}

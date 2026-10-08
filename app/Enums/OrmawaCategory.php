<?php

namespace App\Enums;

enum OrmawaCategory: string
{
    case UKM = 'UKM';
    case LEMBAGA_MAHASISWA = 'LEMBAGA_MAHASISWA';

    public function label(): string
    {
        return match ($this) {
            self::UKM => 'Unit Kegiatan Mahasiswa',
            self::LEMBAGA_MAHASISWA => 'Lembaga Mahasiswa',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }
}

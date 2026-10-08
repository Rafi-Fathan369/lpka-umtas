<?php

namespace App\Enums;

enum ServiceFormProfile: string
{
    case STANDARD = 'STANDARD';
    case LPJ = 'LPJ';
    case ORMAWA_SK = 'ORMAWA_SK';

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Pengajuan umum', self::LPJ => 'LPJ / Laporan Kegiatan', self::ORMAWA_SK => 'SK Kepengurusan ORMAWA',
        };
    }
}

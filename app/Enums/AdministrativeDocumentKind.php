<?php

namespace App\Enums;

enum AdministrativeDocumentKind: string
{
    case LPJ = 'LPJ';
    case SK_KEPENGURUSAN = 'SK_KEPENGURUSAN';

    public function label(): string
    {
        return match ($this) {
            self::LPJ => 'LPJ / Laporan Kegiatan', self::SK_KEPENGURUSAN => 'SK Kepengurusan ORMAWA'
        };
    }
}

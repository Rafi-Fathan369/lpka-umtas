<?php

namespace App\Enums;

enum ActivitySubmitterType: string
{
    case MAHASISWA = 'MAHASISWA';
    case ORMAWA = 'ORMAWA';
    case PANITIA = 'PANITIA';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::MAHASISWA => 'Mahasiswa individu', self::ORMAWA => 'ORMAWA', self::PANITIA => 'Panitia kegiatan', self::LAINNYA => 'Kegiatan mahasiswa lainnya',
        };
    }
}

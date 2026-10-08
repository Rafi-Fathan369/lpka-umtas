<?php

namespace App\Enums;

enum AgendaCategory: string
{
    case RAPAT = 'RAPAT';
    case UNDANGAN = 'UNDANGAN';
    case KEGIATAN = 'KEGIATAN';
    case SEMINAR = 'SEMINAR';
    case PELATIHAN = 'PELATIHAN';
    case DEADLINE = 'DEADLINE';
    case MONITORING = 'MONITORING';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::RAPAT => 'Rapat', self::UNDANGAN => 'Undangan', self::KEGIATAN => 'Kegiatan',
            self::SEMINAR => 'Seminar', self::PELATIHAN => 'Pelatihan', self::DEADLINE => 'Batas waktu',
            self::MONITORING => 'Monitoring', self::LAINNYA => 'Lainnya',
        };
    }
}

<?php

namespace App\Enums;

enum LetterCategory: string
{
    case UNDANGAN = 'UNDANGAN';
    case PEMINJAMAN_RUANGAN = 'PEMINJAMAN_RUANGAN';
    case PERMOHONAN = 'PERMOHONAN';
    case PEMBERITAHUAN = 'PEMBERITAHUAN';
    case REKOMENDASI = 'REKOMENDASI';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::UNDANGAN => 'Undangan', self::PEMINJAMAN_RUANGAN => 'Peminjaman Ruangan', self::PERMOHONAN => 'Permohonan', self::PEMBERITAHUAN => 'Pemberitahuan', self::REKOMENDASI => 'Rekomendasi', self::LAINNYA => 'Lainnya'
        };
    }
}

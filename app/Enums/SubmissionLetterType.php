<?php

namespace App\Enums;

enum SubmissionLetterType: string
{
    case PEMBERITAHUAN = 'PEMBERITAHUAN';
    case PEMINJAMAN = 'PEMINJAMAN';
    case UNDANGAN = 'UNDANGAN';
    case PERMOHONAN = 'PERMOHONAN';
    case REKOMENDASI = 'REKOMENDASI';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::PEMBERITAHUAN => 'Surat pemberitahuan',
            self::PEMINJAMAN => 'Surat peminjaman',
            self::UNDANGAN => 'Surat undangan',
            self::PERMOHONAN => 'Surat permohonan',
            self::REKOMENDASI => 'Surat rekomendasi',
            self::LAINNYA => 'Surat lainnya',
        };
    }
}

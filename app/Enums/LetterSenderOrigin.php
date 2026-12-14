<?php

namespace App\Enums;

enum LetterSenderOrigin: string
{
    case MAHASISWA = 'MAHASISWA';
    case ORMAWA = 'ORMAWA';
    case FAKULTAS_PRODI = 'FAKULTAS_PRODI';
    case UNIT = 'UNIT';
    case INSTANSI_LUAR = 'INSTANSI_LUAR';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::MAHASISWA => 'Mahasiswa', self::ORMAWA => 'ORMAWA', self::FAKULTAS_PRODI => 'Fakultas / Program Studi', self::UNIT => 'Unit / Bagian', self::INSTANSI_LUAR => 'Instansi Luar', self::LAINNYA => 'Lainnya'
        };
    }
}

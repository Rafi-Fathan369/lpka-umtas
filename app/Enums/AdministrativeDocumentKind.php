<?php

namespace App\Enums;

enum AdministrativeDocumentKind: string
{
    case PENGAJUAN = 'PENGAJUAN';
    case PROPOSAL = 'PROPOSAL';
    case LPJ = 'LPJ';
    case SK_KEPENGURUSAN = 'SK_KEPENGURUSAN';
    case SURAT_MASUK = 'SURAT_MASUK';
    case SURAT_KELUAR = 'SURAT_KELUAR';

    public function label(): string
    {
        return match ($this) {
            self::PENGAJUAN => 'Dokumen Pengajuan',
            self::PROPOSAL => 'Proposal Kegiatan',
            self::LPJ => 'LPJ / Laporan Kegiatan', self::SK_KEPENGURUSAN => 'SK Kepengurusan ORMAWA', self::SURAT_MASUK => 'Surat Masuk', self::SURAT_KELUAR => 'Surat Keluar'
        };
    }
}

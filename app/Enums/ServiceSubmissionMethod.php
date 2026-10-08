<?php

namespace App\Enums;

enum ServiceSubmissionMethod: string
{
    case INTERNAL = 'INTERNAL';
    case EXTERNAL_LINK = 'EXTERNAL_LINK';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => 'Pengajuan internal LPKA',
            self::EXTERNAL_LINK => 'Formulir eksternal',
        };
    }
}

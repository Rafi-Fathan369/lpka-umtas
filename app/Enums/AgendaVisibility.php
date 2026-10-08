<?php

namespace App\Enums;

enum AgendaVisibility: string
{
    case PUBLIC = 'PUBLIC';
    case INTERNAL = 'INTERNAL';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIC => 'Publik', self::INTERNAL => 'Internal'
        };
    }
}

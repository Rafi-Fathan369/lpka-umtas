<?php

namespace App\Enums;

enum InternalTaskStatus: string
{
    case ASSIGNED = 'ASSIGNED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case SUBMITTED_FOR_REVIEW = 'SUBMITTED_FOR_REVIEW';
    case REVISION_REQUIRED = 'REVISION_REQUIRED';
    case APPROVED = 'APPROVED';
    case DELIVERED = 'DELIVERED';
    case COMPLETED = 'COMPLETED';

    public function label(): string
    {
        return match ($this) {
            self::ASSIGNED => 'Ditugaskan', self::IN_PROGRESS => 'Dikerjakan', self::SUBMITTED_FOR_REVIEW => 'Menunggu peninjauan',
            self::REVISION_REQUIRED => 'Perlu revisi', self::APPROVED => 'Disetujui; belum diserahkan', self::DELIVERED => 'Diserahkan secara fisik', self::COMPLETED => 'Selesai dan diarsipkan',
        };
    }
}

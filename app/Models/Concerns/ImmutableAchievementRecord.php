<?php

namespace App\Models\Concerns;

use LogicException;

trait ImmutableAchievementRecord
{
    public static function bootImmutableAchievementRecord(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat dan bukti prestasi tidak dapat ditimpa.'));
        static::deleting(fn () => throw new LogicException('Riwayat dan bukti prestasi dipertahankan.'));
    }
}

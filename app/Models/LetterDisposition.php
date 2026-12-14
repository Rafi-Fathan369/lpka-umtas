<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $letter_detail_id
 * @property int|null $recipient_id
 * @property string $recipient_role
 * @property int|null $division_id
 * @property bool $is_active
 * @property CarbonImmutable|null $handled_at
 * @property-read LetterDetail $letterDetail
 * @property-read User|null $recipient
 * @property-read Division|null $division
 */
#[Fillable(['issued_by', 'recipient_id', 'recipient_role', 'division_id', 'note', 'processing_note', 'is_active', 'handled_at', 'revoked_at', 'revoked_by'])]
class LetterDisposition extends Model
{
    protected $hidden = ['note', 'processing_note'];

    protected function casts(): array
    {
        return ['recipient_id' => 'integer', 'division_id' => 'integer', 'letter_detail_id' => 'integer', 'is_active' => 'boolean', 'handled_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (LetterDisposition $disposition): void {
            if ($disposition->isDirty(['letter_detail_id', 'issued_by', 'recipient_id', 'recipient_role', 'division_id', 'note'])) {
                throw new LogicException('Disposisi harus dialihkan melalui catatan baru.');
            }
            if ((! $disposition->getRawOriginal('is_active') && $disposition->isDirty()) || ($disposition->getRawOriginal('handled_at') !== null && $disposition->isDirty(['handled_at', 'processing_note']))) {
                throw new LogicException('Catatan disposisi yang dialihkan atau selesai harus dipertahankan.');
            }
        });
        static::deleting(fn () => throw new LogicException('Riwayat disposisi tidak dapat dihapus.'));
    }

    /** @return BelongsTo<LetterDetail, $this> */
    public function letterDetail(): BelongsTo
    {
        return $this->belongsTo(LetterDetail::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    /** @return BelongsTo<Division, $this> */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}

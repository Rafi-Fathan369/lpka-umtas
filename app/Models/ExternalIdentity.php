<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use LogicException;

#[Fillable(['provider', 'external_subject', 'user_id', 'created_by'])]
class ExternalIdentity extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $identity): void {
            $identity->identity_key = self::keyFor($identity->provider, $identity->external_subject);
        });
        static::updating(fn () => throw new LogicException('Pemetaan identitas tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Pemetaan identitas tidak dapat dihapus.'));
    }

    public static function keyFor(string $provider, #[\SensitiveParameter] string $subject): string
    {
        if (! preg_match('/^[a-z][a-z0-9_-]{1,39}$/D', $provider) || $subject === ''
            || ! mb_check_encoding($subject, 'UTF-8') || mb_strlen($subject, 'UTF-8') > 255
            || preg_match('/[\x00-\x1F\x7F]/', $subject)) {
            throw ValidationException::withMessages(['identity' => 'Identitas eksternal tidak valid.']);
        }

        // Length-prefixed UTF-8 bytes preserve case, accents, and whitespace on every database.
        return hash('sha256', pack('N', strlen($provider)).$provider.pack('N', strlen($subject)).$subject);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}

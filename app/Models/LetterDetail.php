<?php

namespace App\Models;

use App\Enums\LetterCategory;
use App\Enums\LetterSenderOrigin;
use App\Enums\ServiceFormProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * @property int $id
 * @property int $submission_id
 * @property LetterSenderOrigin $sender_origin
 * @property string $organization_name
 * @property LetterCategory|null $category
 * @property string $tracking_secret_hash
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $processed_at
 * @property CarbonImmutable|null $handled_at
 * @property string|null $processing_note
 * @property int|null $assigned_division_id
 * @property-read Submission $submission
 * @property-read LetterDisposition|null $currentDisposition
 */
#[Fillable(['submission_id', 'sender_origin', 'organization_name', 'tracking_secret_hash', 'category', 'verified_at', 'processed_at', 'handled_at', 'processing_note', 'assigned_division_id'])]
class LetterDetail extends Model
{
    protected $hidden = ['tracking_secret_hash'];

    protected function casts(): array
    {
        return ['submission_id' => 'integer', 'assigned_division_id' => 'integer', 'sender_origin' => LetterSenderOrigin::class, 'category' => LetterCategory::class, 'verified_at' => 'immutable_datetime', 'processed_at' => 'immutable_datetime', 'handled_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (LetterDetail $letter): void {
            if ($letter->exists && $letter->isDirty(['submission_id', 'sender_origin', 'organization_name', 'tracking_secret_hash'])) {
                throw new LogicException('Identitas dan tanda terima surat harus dipertahankan.');
            }
            Validator::make($letter->getAttributes(), ['sender_origin' => ['required', Rule::enum(LetterSenderOrigin::class)], 'organization_name' => ['required', 'string', 'max:255'], 'category' => ['nullable', Rule::enum(LetterCategory::class)], 'tracking_secret_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D']])->validate();
            if ($letter->submission->form_profile !== ServiceFormProfile::CORRESPONDENCE) {
                throw ValidationException::withMessages(['letter' => 'Metadata surat harus menggunakan profil persuratan.']);
            }
        });
        static::deleting(fn () => throw new LogicException('Riwayat surat harus dipertahankan.'));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return HasMany<LetterDisposition, $this> */
    public function dispositions(): HasMany
    {
        return $this->hasMany(LetterDisposition::class)->orderByDesc('id');
    }

    /** @return HasOne<LetterDisposition, $this> */
    public function currentDisposition(): HasOne
    {
        return $this->hasOne(LetterDisposition::class)->where('is_active', true);
    }

    public function publicStatus(): string
    {
        return match ($this->submission->status) {
            'COMPLETED' => 'SELESAI', 'REJECTED' => 'DITOLAK', 'REVISION_REQUIRED' => 'PERLU PERBAIKAN',
            'IN_REVIEW', 'REVISED', 'APPROVED' => $this->processed_at ? 'DIPROSES' : ($this->verified_at ? 'DIVERIFIKASI' : 'DITERIMA'),
            default => 'DITERIMA',
        };
    }
}

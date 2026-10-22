<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $proposal_id
 * @property int $lpj_service_type_id
 * @property int $deadline_days
 * @property string $confirmation_status
 * @property CarbonImmutable|null $actual_end_date
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $due_at
 * @property string|null $correction_reason
 * @property int|null $lpj_submission_id
 * @property-read Submission $proposal
 * @property-read Submission|null $lpj
 * @property-read ServiceType $lpjService
 */
class ProposalFollowUp extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Gunakan tindakan konfirmasi kegiatan yang terotorisasi.'));
        static::deleting(fn () => throw new LogicException('Hubungan Proposal–LPJ harus dipertahankan.'));
    }

    protected function casts(): array
    {
        return ['proposal_id' => 'integer', 'lpj_service_type_id' => 'integer', 'lpj_submission_id' => 'integer', 'deadline_days' => 'integer', 'actual_end_date' => 'immutable_date', 'confirmed_at' => 'immutable_datetime', 'verified_at' => 'immutable_datetime', 'due_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Submission, $this> */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'proposal_id');
    }

    /** @return BelongsTo<Submission, $this> */
    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'lpj_submission_id');
    }

    /** @return BelongsTo<ServiceType, $this> */
    public function lpjService(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class, 'lpj_service_type_id');
    }

    public function isLate(): bool
    {
        $submitted = $this->lpj?->getAttribute('submitted_at');

        return $this->due_at !== null && ($submitted ?? now()->startOfSecond())->greaterThan($this->due_at);
    }

    public function stage(): string
    {
        if ($this->lpj) {
            return match ($this->lpj->status) {
                'COMPLETED' => 'complete', 'REJECTED' => 'rejected', 'REVISION_REQUIRED' => 'revision', default => 'review',
            };
        }
        if ($this->proposal->status !== 'APPROVED') {
            return match ($this->proposal->status) {
                'DRAFT' => 'proposal_draft', 'REVISION_REQUIRED' => 'proposal_revision', 'REJECTED' => 'proposal_rejected', default => 'proposal',
            };
        }
        if ($this->confirmation_status !== 'VERIFIED') {
            return $this->confirmation_status === 'PENDING' ? 'verification' : 'confirmation';
        }

        return $this->isLate() ? 'late' : ($this->due_at?->lessThanOrEqualTo(now()->addDays(2)) ? 'due_soon' : 'upload');
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return ['proposal' => 'Proposal diperiksa', 'proposal_draft' => 'Draf proposal', 'proposal_revision' => 'Proposal perlu revisi', 'proposal_rejected' => 'Proposal ditolak', 'confirmation' => 'Menunggu konfirmasi kegiatan', 'verification' => 'Tanggal menunggu verifikasi', 'upload' => 'Menunggu unggah LPJ', 'due_soon' => 'Mendekati tenggat', 'late' => 'Terlambat', 'review' => 'LPJ sedang diperiksa', 'revision' => 'LPJ perlu revisi', 'rejected' => 'LPJ ditolak', 'complete' => 'LPJ selesai'];
    }
}

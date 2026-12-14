<?php

namespace App\Models;

use App\Enums\AdministrativeDocumentKind;
use App\Enums\ServiceFormProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * @property int $id
 * @property int $submission_id
 * @property int|null $submission_file_id
 * @property int|null $submission_output_file_id
 * @property AdministrativeDocumentKind $kind
 * @property bool $is_active
 * @property CarbonImmutable $document_date
 * @property-read Submission $submission
 * @property-read SubmissionFile|null $sourceFile
 * @property-read SubmissionOutputFile|null $outputFile
 */
#[Fillable(['submission_id', 'submission_file_id', 'submission_output_file_id', 'kind', 'document_date', 'is_active', 'created_by'])]
class AdministrativeDocumentEntry extends Model
{
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['submission_id' => 'integer', 'submission_file_id' => 'integer', 'submission_output_file_id' => 'integer', 'kind' => AdministrativeDocumentKind::class, 'document_date' => 'immutable_date', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (AdministrativeDocumentEntry $entry): void {
            if ($entry->exists && $entry->isDirty(['submission_id', 'submission_file_id', 'submission_output_file_id', 'kind', 'document_date', 'created_by'])) {
                throw new LogicException('Referensi arsip tidak dapat diganti.');
            }
            $source = $entry->submission_file_id ? SubmissionFile::find($entry->submission_file_id) : SubmissionOutputFile::find($entry->submission_output_file_id);
            $root = Submission::find($entry->submission_id);
            $kind = $entry->getAttribute('kind');
            if (($entry->submission_file_id === null) === ($entry->submission_output_file_id === null) || ! $source || ! $root || $source->submission_id !== $root->id || ! ($root->status === 'COMPLETED' || ($kind === AdministrativeDocumentKind::PROPOSAL && $root->status === 'APPROVED'))
                || ($kind === AdministrativeDocumentKind::LPJ && ($root->form_profile !== ServiceFormProfile::LPJ || ! $entry->submission_file_id))
                || ($kind === AdministrativeDocumentKind::PROPOSAL && ! $entry->submission_file_id)
                || ($kind === AdministrativeDocumentKind::PENGAJUAN && ($root->form_profile !== ServiceFormProfile::STANDARD || ! $entry->submission_file_id))
                || ($kind === AdministrativeDocumentKind::SK_KEPENGURUSAN && ($root->form_profile !== ServiceFormProfile::ORMAWA_SK || ! $entry->submission_output_file_id))
                || ($kind === AdministrativeDocumentKind::SURAT_MASUK && (! $root->isLetter() || ! $entry->submission_file_id || ! $root->letterDetail))
                || ! $kind instanceof AdministrativeDocumentKind || $kind === AdministrativeDocumentKind::SURAT_KELUAR) {
                throw ValidationException::withMessages(['archive' => 'Arsip harus merujuk satu dokumen milik pengajuan selesai dengan profil yang sesuai.']);
            }
        });
        static::deleting(fn () => throw new LogicException('Nonaktifkan indeks untuk mempertahankan referensi arsip.'));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<SubmissionFile, $this> */
    public function sourceFile(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class, 'submission_file_id');
    }

    /** @return BelongsTo<SubmissionOutputFile, $this> */
    public function outputFile(): BelongsTo
    {
        return $this->belongsTo(SubmissionOutputFile::class, 'submission_output_file_id');
    }
}

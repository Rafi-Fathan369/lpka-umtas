<?php

namespace App\Actions\Submissions;

use App\Enums\AdministrativeDocumentKind;
use App\Enums\ServiceFormProfile;
use App\Models\AdministrativeDocumentEntry;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SyncAdministrativeDocumentsAction
{
    public function execute(Submission $submission, User $actor): void
    {
        DB::transaction(function () use ($submission, $actor): void {
            $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('view', $submission);
            abort_unless(! $actor->hasRole('mahasiswa') && $actor->hasAnyRole(['super_admin', 'kepala_bagian', 'kepala_lpka']), 403);
            if ($submission->status === 'APPROVED' && $submission->proposalFollowUp()->exists()) {
                foreach ($submission->files()->where('is_current', true)->get() as $file) {
                    $this->index($submission, $actor, ['submission_file_id' => $file->id], AdministrativeDocumentKind::PROPOSAL, now('Asia/Jakarta')->format('Y-m-d'));
                }

                return;
            }
            if ($submission->status !== 'COMPLETED') {
                return;
            }
            if ($submission->form_profile === ServiceFormProfile::LPJ) {
                app(SubmissionProfileRules::class)->assertLpjRequirements($submission->serviceType);
                foreach ($submission->files()->where('is_current', true)->get() as $file) {
                    $this->index($submission, $actor, ['submission_file_id' => $file->id], AdministrativeDocumentKind::LPJ, $submission->activity_date?->format('Y-m-d') ?? $submission->getAttribute('completed_at')->format('Y-m-d'));
                }
            } elseif ($submission->isLetter()) {
                foreach ($submission->files()->where('is_current', true)->get() as $file) {
                    $this->index($submission, $actor, ['submission_file_id' => $file->id], AdministrativeDocumentKind::SURAT_MASUK, $submission->getAttribute('completed_at')->format('Y-m-d'));
                }
            } elseif ($submission->form_profile === ServiceFormProfile::ORMAWA_SK) {
                foreach ($submission->outputFiles()->get() as $file) {
                    $this->index($submission, $actor, ['submission_output_file_id' => $file->id], AdministrativeDocumentKind::SK_KEPENGURUSAN, $file->document_date->format('Y-m-d'));
                }
            }
        });
    }

    /** @param array<string, int> $reference */
    private function index(Submission $submission, User $actor, array $reference, AdministrativeDocumentKind $kind, string $date): void
    {
        $entry = AdministrativeDocumentEntry::firstOrCreate($reference, ['submission_id' => $submission->id, 'kind' => $kind, 'document_date' => $date, 'created_by' => $actor->id]);
        if ($entry->wasRecentlyCreated) {
            app(AuditRecorder::class)->record('ADMINISTRATIVE_DOCUMENT_INDEXED', $actor, $entry, $submission->division_id);
        }
    }
}

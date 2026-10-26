<?php

namespace App\Policies;

use App\Enums\AdministrativeDocumentKind;
use App\Enums\ServiceFormProfile;
use App\Models\AdministrativeDocumentEntry;
use App\Models\User;

class AdministrativeDocumentEntryPolicy
{
    public function viewAny(User $user): bool
    {
        if (! $user->canAccessApplication() || $user->hasRole('mahasiswa')) {
            return false;
        }
        if ($user->hasRole('kepala_bagian')) {
            return $user->can('view-own-report-archive');
        }

        return $user->hasAnyRole(['super_admin', 'kepala_lpka']) && $user->can('view-all-report-archive');
    }

    public function view(User $user, AdministrativeDocumentEntry $entry): bool
    {
        if (! $this->viewAny($user) || ! ($entry->submission->status === 'COMPLETED' || ($entry->kind === AdministrativeDocumentKind::PROPOSAL && $entry->submission->status === 'APPROVED')) || ! $user->can('view', $entry->submission)) {
            return false;
        }
        $isSk = $entry->kind === AdministrativeDocumentKind::SK_KEPENGURUSAN && $entry->submission->form_profile === ServiceFormProfile::ORMAWA_SK && $entry->submission_output_file_id !== null && $entry->submission_file_id === null;
        $isLetter = $entry->kind === AdministrativeDocumentKind::SURAT_MASUK && $entry->submission->isLetter() && $entry->submission_file_id !== null && $entry->submission_output_file_id === null;
        $isLpj = $entry->kind === AdministrativeDocumentKind::LPJ && $entry->submission->form_profile === ServiceFormProfile::LPJ && $entry->submission_file_id !== null && $entry->submission_output_file_id === null;
        $isProposal = $entry->kind === AdministrativeDocumentKind::PROPOSAL && $entry->submission_file_id !== null && $entry->submission_output_file_id === null;
        $isOrdinary = $entry->kind === AdministrativeDocumentKind::PENGAJUAN && $entry->submission->form_profile === ServiceFormProfile::STANDARD && $entry->submission_file_id !== null && $entry->submission_output_file_id === null;
        if (! $isSk && ! $isLetter && ! $isLpj && ! $isProposal && ! $isOrdinary) {
            return false;
        }
        $file = $entry->sourceFile ?? $entry->outputFile;

        return $file !== null && $file->submission_id === $entry->submission_id && $user->can('download', $file);
    }

    public function update(User $user, AdministrativeDocumentEntry $entry): bool
    {
        return $user->hasRole('super_admin') && ! $user->hasRole('kepala_bagian') && $user->can('manage-settings') && $this->view($user, $entry);
    }
}

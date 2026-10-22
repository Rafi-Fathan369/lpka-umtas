<?php

namespace App\Services\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ProposalV5
{
    public function administrator(User $actor): bool
    {
        return $actor->canAccessApplication() && $actor->hasVerifiedEmail() && $actor->hasRole('super_admin')
            && ! $actor->hasAnyRole(['mahasiswa', 'kepala_bagian', 'kepala_lpka']) && $actor->can('view-submission') && $actor->can('verify-submission');
    }

    public function head(User $actor, Submission $submission): bool
    {
        return $actor->hasVerifiedEmail() && $actor->canAccessApplication() && $actor->hasRole('kepala_lpka')
            && ! $actor->hasAnyRole(['mahasiswa', 'kepala_bagian', 'super_admin']) && $actor->can('approve-head-submission')
            && $actor->can('view', $submission) && (bool) $submission->getAttribute('proposal_v5');
    }

    public function assertConfiguration(ServiceType $service): void
    {
        $roles = $service->workflowSteps()->orderBy('step_order')->pluck('role_key')->all();
        if ($service->code !== 'PROP' || $service->form_profile !== ServiceFormProfile::STANDARD || ! $service->acceptsInternalSubmissions() || $service->is_confidential || $service->allow_guest || ! $service->proposal_lpj_enabled
            || ! in_array($roles, [['super_admin', 'kepala_lpka'], ['super_admin', 'kepala_bagian', 'kepala_lpka']], true)
            || (! $service->getAttribute('proposal_direct_allowed') && ! $service->getAttribute('proposal_division_allowed'))
            || ($service->getAttribute('proposal_division_allowed') && ! in_array('kepala_bagian', $roles, true))) {
            throw ValidationException::withMessages(['workflow' => 'V5 khusus PROP internal nonrahasia, akun mahasiswa, dengan Admin → Kepala LPKA dan tahap Kepala Bagian jika jalur bagian diizinkan. Konfigurasi workflow existing terlebih dahulu; riwayat tidak ditulis ulang.']);
        }
        app(ProposalLpjConfiguration::class)->assertValid($service);
        if (! $service->requirements()->get()->contains(fn ($requirement) => $requirement->is_required && in_array('pdf', $requirement->allowed_extensions, true) && (float) $requirement->max_size_mb <= 20)) {
            throw ValidationException::withMessages(['workflow' => 'Proposal V5 memerlukan dokumen PDF wajib maksimal 20 MB untuk diperiksa.']);
        }
    }

    public function holding(Submission $submission): bool
    {
        return (bool) $submission->getAttribute('proposal_v5') && $submission->adminFollowUps()->whereIn('kind', ['meeting', 'hardcopy', 'return_admin'])->where('status', '!=', 'DONE')->exists();
    }
}

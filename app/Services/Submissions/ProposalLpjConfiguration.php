<?php

namespace App\Services\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use Illuminate\Validation\ValidationException;

class ProposalLpjConfiguration
{
    public function assertValid(ServiceType $proposal): ServiceType
    {
        $lpj = ServiceType::find($proposal->lpj_service_type_id);
        if ($proposal->form_profile !== ServiceFormProfile::STANDARD || ! $proposal->acceptsInternalSubmissions() || $proposal->allow_guest || $proposal->is_confidential
            || ! $lpj || $lpj->id === $proposal->id || $lpj->form_profile !== ServiceFormProfile::LPJ || ! $lpj->isAvailable() || ! $lpj->acceptsInternalSubmissions()
            || $lpj->is_confidential || $lpj->allow_guest || $lpj->division_id !== $proposal->division_id || ! $lpj->workflowSteps()->exists()
            || $proposal->lpj_deadline_days < 1 || $proposal->lpj_deadline_days > 365) {
            throw ValidationException::withMessages(['lpj_service_type_id' => 'Pilih layanan LPJ internal yang siap, tidak rahasia, dan pada bagian yang sama. Proposal harus berupa pengajuan umum khusus akun mahasiswa. Tenggat 1–365 hari.']);
        }
        app(SubmissionProfileRules::class)->assertLpjRequirements($lpj);

        return $lpj;
    }
}

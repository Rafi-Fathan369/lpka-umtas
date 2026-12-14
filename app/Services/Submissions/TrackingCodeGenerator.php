<?php

namespace App\Services\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\Submission;

class TrackingCodeGenerator
{
    public function generate(ServiceFormProfile $profile = ServiceFormProfile::STANDARD): string
    {
        do {
            $code = ($profile === ServiceFormProfile::CORRESPONDENCE ? 'SURAT-LPKA-' : 'LPKA-').now()->format('Y').'-'.strtoupper(bin2hex(random_bytes(12)));
        } while (Submission::where('tracking_code', $code)->exists());

        return $code;
    }
}

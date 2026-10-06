<?php

namespace App\Services\Submissions;

use App\Models\Submission;

class TrackingCodeGenerator
{
    public function generate(): string
    {
        do {
            $code = 'LPKA-'.now()->format('Y').'-'.strtoupper(bin2hex(random_bytes(12)));
        } while (Submission::where('tracking_code', $code)->exists());

        return $code;
    }
}

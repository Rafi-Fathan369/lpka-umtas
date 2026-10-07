<?php

namespace App\Integrations;

use App\Contracts\Integrations\AlumniInformationProvider;
use App\Contracts\Integrations\CampusSsoProvider;
use App\Contracts\Integrations\MessagingProvider;
use App\Contracts\Integrations\StudentInformationProvider;
use App\DTOs\Integrations\AlumniData;
use App\DTOs\Integrations\IntegrationResult;
use App\DTOs\Integrations\OutboundMessage;
use App\DTOs\Integrations\SsoIdentity;
use App\DTOs\Integrations\StudentData;

final class DisabledIntegrationProvider implements AlumniInformationProvider, CampusSsoProvider, MessagingProvider, StudentInformationProvider
{
    public function findStudentByNim(#[\SensitiveParameter] string $nim): ?StudentData
    {
        return null;
    }

    public function findAlumniByNim(#[\SensitiveParameter] string $nim): ?AlumniData
    {
        return null;
    }

    public function verifyAssertion(#[\SensitiveParameter] string $assertion): ?SsoIdentity
    {
        return null;
    }

    public function sendMessage(#[\SensitiveParameter] OutboundMessage $message): IntegrationResult
    {
        return new IntegrationResult('SKIPPED', 'DISABLED');
    }
}

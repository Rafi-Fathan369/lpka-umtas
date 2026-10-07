<?php

namespace App\Integrations\Fakes;

use App\Contracts\Integrations\CampusSsoProvider;
use App\DTOs\Integrations\SsoIdentity;

final class FakeCampusSsoProvider implements CampusSsoProvider
{
    /** @var array<string, SsoIdentity> */
    private array $identities = [];

    public function add(#[\SensitiveParameter] string $assertion, SsoIdentity $identity): void
    {
        $this->identities[hash('sha256', $assertion)] = $identity;
    }

    public function verifyAssertion(#[\SensitiveParameter] string $assertion): ?SsoIdentity
    {
        return $this->identities[hash('sha256', $assertion)] ?? null;
    }
}

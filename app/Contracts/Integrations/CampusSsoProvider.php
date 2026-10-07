<?php

namespace App\Contracts\Integrations;

use App\DTOs\Integrations\SsoIdentity;

interface CampusSsoProvider
{
    // An official adapter must verify its protocol's assertion before returning an identity.
    public function verifyAssertion(#[\SensitiveParameter] string $assertion): ?SsoIdentity;
}

<?php

namespace App\DTOs\Integrations;

final readonly class SsoIdentity
{
    public function __construct(
        public string $provider,
        public string $externalSubject,
        public ?string $name = null,
        public ?string $email = null,
    ) {}
}

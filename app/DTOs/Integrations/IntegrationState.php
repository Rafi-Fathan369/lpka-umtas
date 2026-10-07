<?php

namespace App\DTOs\Integrations;

final readonly class IntegrationState
{
    public function __construct(
        public string $key,
        public string $name,
        public bool $requestedEnabled,
        public bool $enabled,
        public bool $configured,
        public string $driver,
        public string $reason,
    ) {}
}

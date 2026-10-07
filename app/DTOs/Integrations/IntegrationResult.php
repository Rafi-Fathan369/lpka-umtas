<?php

namespace App\DTOs\Integrations;

use InvalidArgumentException;

final readonly class IntegrationResult
{
    public function __construct(public string $status = 'SUCCESS', public ?string $code = null, public ?bool $found = null)
    {
        if (! in_array($status, ['SUCCESS', 'SKIPPED'], true)) {
            throw new InvalidArgumentException('Hasil integrasi tidak valid.');
        }
    }
}

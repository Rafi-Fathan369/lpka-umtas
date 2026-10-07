<?php

namespace App\DTOs\Integrations;

use InvalidArgumentException;

final readonly class OutboundMessage
{
    public function __construct(
        public string $destination,
        public string $idempotencyKey,
        public string $template = 'submission_update',
    ) {
        if ($template !== 'submission_update' || ! preg_match('/^[a-f0-9]{64}$/D', $idempotencyKey)) {
            throw new InvalidArgumentException('Template atau kunci pengiriman tidak valid.');
        }
    }
}

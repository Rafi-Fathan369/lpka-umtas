<?php

namespace App\Integrations\Fakes;

use App\Contracts\Integrations\MessagingProvider;
use App\DTOs\Integrations\IntegrationResult;
use App\DTOs\Integrations\OutboundMessage;

final class FakeMessagingProvider implements MessagingProvider
{
    /** @var array<string, OutboundMessage> */
    public array $messages = [];

    public function sendMessage(#[\SensitiveParameter] OutboundMessage $message): IntegrationResult
    {
        $this->messages[$message->idempotencyKey] ??= $message;

        return new IntegrationResult;
    }
}

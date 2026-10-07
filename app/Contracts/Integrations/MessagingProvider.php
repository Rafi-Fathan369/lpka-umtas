<?php

namespace App\Contracts\Integrations;

use App\DTOs\Integrations\IntegrationResult;
use App\DTOs\Integrations\OutboundMessage;

interface MessagingProvider
{
    public function sendMessage(#[\SensitiveParameter] OutboundMessage $message): IntegrationResult;
}

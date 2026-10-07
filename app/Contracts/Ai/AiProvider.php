<?php

namespace App\Contracts\Ai;

use App\DTOs\Ai\AiGeneration;
use App\DTOs\Ai\AiRequest;

interface AiProvider
{
    public function generate(#[\SensitiveParameter] AiRequest $request): AiGeneration;
}

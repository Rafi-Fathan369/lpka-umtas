<?php

namespace App\Integrations\Ai;

use App\Contracts\Ai\AiProvider;
use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\Ai\AiGeneration;
use App\DTOs\Ai\AiRequest;
use App\DTOs\Ai\EmbeddingVector;
use RuntimeException;

class DisabledAiProvider implements AiProvider, EmbeddingProvider
{
    public function generate(#[\SensitiveParameter] AiRequest $request): AiGeneration
    {
        throw new RuntimeException('Fitur AI belum dikonfigurasi.');
    }

    public function embed(#[\SensitiveParameter] string $text): ?EmbeddingVector
    {
        return null;
    }
}

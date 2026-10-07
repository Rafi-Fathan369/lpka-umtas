<?php

namespace App\Contracts\Ai;

use App\DTOs\Ai\EmbeddingVector;

interface EmbeddingProvider
{
    public function embed(#[\SensitiveParameter] string $text): ?EmbeddingVector;
}

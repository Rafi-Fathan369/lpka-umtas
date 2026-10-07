<?php

namespace App\Integrations\Ai;

use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\Ai\EmbeddingVector;

class FakeEmbeddingProvider implements EmbeddingProvider
{
    public function embed(#[\SensitiveParameter] string $text): ?EmbeddingVector
    {
        // Deterministic test vector, not production semantic search.
        return new EmbeddingVector('fake-test-vector', array_map(fn ($byte): float => hexdec($byte) / 255, str_split(substr(hash('sha256', $text), 0, 16), 2)));
    }
}

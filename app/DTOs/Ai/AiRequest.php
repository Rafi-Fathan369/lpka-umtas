<?php

namespace App\DTOs\Ai;

final readonly class AiRequest
{
    /** @param list<KnowledgeSnippet> $sources */
    public function __construct(public string $feature, public string $question, public array $sources, public int $maxOutputTokens) {}
}

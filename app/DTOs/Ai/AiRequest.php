<?php

namespace App\DTOs\Ai;

final readonly class AiRequest
{
    /** @param list<KnowledgeSnippet> $sources
     * @param  list<array{role: string, content: string}>  $history
     */
    public function __construct(public string $feature, public string $question, public array $sources, public int $maxOutputTokens, public array $history = []) {}
}

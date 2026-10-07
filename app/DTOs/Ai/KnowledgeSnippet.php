<?php

namespace App\DTOs\Ai;

final readonly class KnowledgeSnippet
{
    public function __construct(public string $content, public SourceReference $reference) {}
}

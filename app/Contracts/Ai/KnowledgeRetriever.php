<?php

namespace App\Contracts\Ai;

use App\DTOs\Ai\KnowledgeSnippet;

interface KnowledgeRetriever
{
    /** @return list<KnowledgeSnippet> */
    public function search(string $question, bool $servicesOnly = false): array;
}

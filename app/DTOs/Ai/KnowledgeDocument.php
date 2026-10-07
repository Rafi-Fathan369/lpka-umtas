<?php

namespace App\DTOs\Ai;

final readonly class KnowledgeDocument
{
    public function __construct(public string $type, public int $id, public string $title, public string $content, public string $url) {}

    public function checksum(): string
    {
        return hash('sha256', json_encode([$this->type, $this->id, $this->title, $this->content, $this->url], JSON_THROW_ON_ERROR));
    }
}

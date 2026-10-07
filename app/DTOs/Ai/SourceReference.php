<?php

namespace App\DTOs\Ai;

final readonly class SourceReference
{
    public function __construct(public string $title, public string $type, public string $url) {}
}

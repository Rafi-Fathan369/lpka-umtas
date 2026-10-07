<?php

namespace App\DTOs\Ai;

final readonly class AiGeneration
{
    /** @param list<int> $sourceIndices
     * @param  list<string>  $suggestions
     */
    public function __construct(public string $text, public array $sourceIndices = [], public array $suggestions = [], public ?int $inputUnits = null, public ?int $outputUnits = null) {}
}

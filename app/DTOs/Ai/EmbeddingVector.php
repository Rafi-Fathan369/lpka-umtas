<?php

namespace App\DTOs\Ai;

final readonly class EmbeddingVector
{
    /** @param list<float> $values */
    public function __construct(public string $model, public array $values)
    {
        if ($values === [] || count($values) > 2048 || count(array_filter($values, fn ($v) => ! is_finite($v))) > 0) {
            throw new \InvalidArgumentException('Vektor embedding tidak valid.');
        }
    }
}

<?php

namespace App\DTOs\Integrations;

final readonly class AlumniData
{
    public function __construct(
        public string $nim,
        public ?string $name = null,
        public ?string $studyProgram = null,
        public ?int $graduationYear = null,
        public ?bool $verified = null,
    ) {}
}

<?php

namespace App\DTOs\Integrations;

final readonly class StudentData
{
    public function __construct(
        public string $nim,
        public ?string $name = null,
        public ?string $faculty = null,
        public ?string $studyProgram = null,
        public ?string $academicStatus = null,
        public ?string $email = null,
        public ?int $cohort = null,
    ) {}
}

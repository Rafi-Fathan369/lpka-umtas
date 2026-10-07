<?php

namespace App\Integrations\Fakes;

use App\Contracts\Integrations\StudentInformationProvider;
use App\DTOs\Integrations\StudentData;

final class FakeStudentInformationProvider implements StudentInformationProvider
{
    /** @var array<string, StudentData> */
    private array $students = [];

    public function add(StudentData $student): void
    {
        $this->students[$student->nim] = $student;
    }

    public function findStudentByNim(#[\SensitiveParameter] string $nim): ?StudentData
    {
        return $this->students[$nim] ?? null;
    }
}

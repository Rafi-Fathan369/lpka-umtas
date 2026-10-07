<?php

namespace App\Contracts\Integrations;

use App\DTOs\Integrations\StudentData;

interface StudentInformationProvider
{
    public function findStudentByNim(#[\SensitiveParameter] string $nim): ?StudentData;
}

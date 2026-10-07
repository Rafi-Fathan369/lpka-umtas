<?php

namespace App\Contracts\Integrations;

use App\DTOs\Integrations\AlumniData;

interface AlumniInformationProvider
{
    public function findAlumniByNim(#[\SensitiveParameter] string $nim): ?AlumniData;
}

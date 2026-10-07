<?php

namespace App\Integrations\Fakes;

use App\Contracts\Integrations\AlumniInformationProvider;
use App\DTOs\Integrations\AlumniData;

final class FakeAlumniInformationProvider implements AlumniInformationProvider
{
    /** @var array<string, AlumniData> */
    private array $alumni = [];

    public function add(AlumniData $alumnus): void
    {
        $this->alumni[$alumnus->nim] = $alumnus;
    }

    public function findAlumniByNim(#[\SensitiveParameter] string $nim): ?AlumniData
    {
        return $this->alumni[$nim] ?? null;
    }
}

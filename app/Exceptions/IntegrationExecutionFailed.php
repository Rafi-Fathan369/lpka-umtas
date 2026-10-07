<?php

namespace App\Exceptions;

use RuntimeException;

class IntegrationExecutionFailed extends RuntimeException
{
    public function __construct()
    {
        // Never chain the provider exception: queue failure stores must not capture its payload.
        parent::__construct('Operasi integrasi gagal. Percobaan ulang dibatasi.');
    }
}

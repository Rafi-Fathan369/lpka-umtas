<?php

namespace App\Services\Submissions;

use setasign\Fpdi\Fpdi;

class EndorsementPdf extends Fpdi
{
    public function hasInteractiveForm(): bool
    {
        if ($this->currentReaderId === null) {
            return false;
        }
        $catalog = $this->getPdfReader($this->currentReaderId)->getParser()->getCatalog()->value;

        return isset($catalog['AcroForm']) || isset($catalog['Perms']);
    }
}

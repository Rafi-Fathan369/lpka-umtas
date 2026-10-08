<?php

namespace App\Services\Agendas;

use App\Services\Reporting\ReportFileValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class AgendaAttachmentValidator
{
    public function validate(UploadedFile $file): void
    {
        try {
            if (strtolower($file->getClientOriginalExtension()) !== 'pdf') {
                throw ValidationException::withMessages(['file' => 'PDF diperlukan.']);
            }
            app(ReportFileValidator::class)->validate($file);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['file' => 'Lampiran harus berupa PDF valid, maksimal 20 MB.']);
        }
    }
}

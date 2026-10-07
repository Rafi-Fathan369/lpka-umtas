<?php

namespace App\Services\Reporting;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mime\MimeTypes;
use ZipArchive;

class ReportFileValidator
{
    public function validate(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $this->mime($file);
        $valid = $file->isValid() && in_array($extension, ['pdf', 'docx', 'xlsx'], true)
            && $file->getSize() > 0 && $file->getSize() <= 20 * 1024 * 1024 && mb_strlen($file->getClientOriginalName()) <= 255;
        if ($valid && $extension === 'pdf') {
            $valid = $mime === 'application/pdf' && file_get_contents($file->getPathname(), false, null, 0, 5) === '%PDF-';
        } elseif ($valid) {
            $valid = in_array($mime, array_merge(['application/zip'], MimeTypes::getDefault()->getMimeTypes($extension)), true);
            $zip = new ZipArchive;
            if ($valid && $zip->open($file->getPathname()) === true) {
                try {
                    $valid = $zip->locateName('[Content_Types].xml') !== false
                        && $zip->locateName($extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml') !== false
                        && $zip->locateName('word/vbaProject.bin') === false && $zip->locateName('xl/vbaProject.bin') === false;
                } finally {
                    $zip->close();
                }
            } else {
                $valid = false;
            }
        }
        if (! $valid) {
            throw ValidationException::withMessages(['file' => 'Gunakan PDF, DOCX, atau XLSX yang valid, tanpa makro, maksimal 20 MB.']);
        }
    }

    public function mime(UploadedFile $file): string
    {
        return MimeTypes::getDefault()->guessMimeType($file->getPathname()) ?? 'application/octet-stream';
    }
}

<?php

namespace App\Services\PublicWebsite;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mime\MimeTypes;
use ZipArchive;

class PublicUploadValidator
{
    public function validate(UploadedFile $upload, string $field): void
    {
        $document = $field === 'file';
        $extension = strtolower($upload->getClientOriginalExtension());
        $allowed = $document ? ['pdf', 'docx', 'xlsx'] : ['jpg', 'jpeg', 'png', 'webp'];
        $max = ($document ? 20 : 4) * 1024 * 1024;
        $mime = $this->mime($upload);
        $valid = $upload->isValid() && in_array($extension, $allowed, true) && $upload->getSize() > 0 && $upload->getSize() <= $max && mb_strlen($upload->getClientOriginalName()) <= 255;
        $validMime = in_array($mime, MimeTypes::getDefault()->getMimeTypes($extension), true);
        if (! $document) {
            $dimensions = @getimagesize($upload->getPathname());
            $valid = $valid && $dimensions !== false && $dimensions[0] > 0 && $dimensions[1] > 0;
        }
        if (! $validMime && $mime === 'application/zip' && in_array($extension, ['docx', 'xlsx'], true)) {
            $zip = new ZipArchive;
            if ($zip->open($upload->getPathname()) === true) {
                try {
                    $validMime = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName($extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml') !== false;
                } finally {
                    $zip->close();
                }
            }
        }
        if (! $valid || ! $validMime) {
            throw ValidationException::withMessages([$field => 'Isi, ekstensi, tipe MIME, atau ukuran berkas tidak sesuai ketentuan.']);
        }
    }

    public function mime(UploadedFile $upload): string
    {
        return MimeTypes::getDefault()->guessMimeType($upload->getPathname()) ?? 'application/octet-stream';
    }
}

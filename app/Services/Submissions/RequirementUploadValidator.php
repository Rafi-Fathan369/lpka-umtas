<?php

namespace App\Services\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Services\Reporting\ReportFileValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mime\MimeTypes;
use ZipArchive;

class RequirementUploadValidator
{
    /** @param array<int|string, UploadedFile> $uploads */
    public function validate(ServiceType $service, array $uploads, bool $complete, ?Submission $submission = null): void
    {
        app(SubmissionProfileRules::class)->assertLpjRequirements($service);
        $errors = [];
        $requirements = $service->requirements()->get()->keyBy('id');
        foreach ($uploads as $id => $file) {
            $requirement = $requirements->get($id);
            $key = 'files.'.$id;
            if (! $requirement) {
                $errors[$key] = 'Dokumen bukan persyaratan layanan ini.';

                continue;
            }
            $extension = strtolower($file->getClientOriginalExtension());
            if (in_array($service->form_profile, [ServiceFormProfile::LPJ, ServiceFormProfile::CORRESPONDENCE], true)) {
                try {
                    if ($extension !== 'pdf') {
                        throw ValidationException::withMessages([$key => 'Dokumen wajib berupa PDF.']);
                    }
                    app(ReportFileValidator::class)->validate($file);
                } catch (ValidationException $exception) {
                    $errors[$key] = 'Dokumen wajib berupa PDF valid, maksimal 20 MB.';

                    continue;
                }
            }
            if (! $file->isValid() || ! in_array($extension, $requirement->allowed_extensions, true)) {
                $errors[$key] = 'Ekstensi dokumen tidak diizinkan.';
            } elseif (! $this->validMime($file, $extension)) {
                $errors[$key] = 'Isi dan tipe MIME dokumen tidak sesuai dengan ekstensi.';
            } elseif ($file->getSize() > (float) $requirement->max_size_mb * 1024 * 1024) {
                $errors[$key] = 'Ukuran dokumen melebihi batas layanan.';
            } elseif (mb_strlen($file->getClientOriginalName()) > 255) {
                $errors[$key] = 'Nama dokumen maksimal 255 karakter.';
            }
        }
        if ($complete) {
            foreach ($requirements as $requirement) {
                if ($requirement->is_required && ! isset($uploads[$requirement->id])
                    && ! ($submission?->files()->where('service_requirement_id', $requirement->id)->where('is_current', true)->exists() ?? false)) {
                    $errors['files.'.$requirement->id] = $requirement->name.' wajib diunggah.';
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function validMime(UploadedFile $file, string $extension): bool
    {
        $mime = $this->mime($file);
        if (in_array($mime, MimeTypes::getDefault()->getMimeTypes($extension), true)) {
            return true;
        }
        // Office and OpenDocument files can be identified by finfo as ZIP containers.
        $entries = ['docx' => 'word/document.xml', 'xlsx' => 'xl/workbook.xml', 'pptx' => 'ppt/presentation.xml', 'odt' => 'mimetype'];
        if ($mime !== 'application/zip' || ! isset($entries[$extension])) {
            return false;
        }
        $zip = new ZipArchive;
        if ($zip->open($file->getPathname()) !== true) {
            return false;
        }
        try {
            return $extension === 'odt'
                ? $zip->getFromName('mimetype') === 'application/vnd.oasis.opendocument.text'
                : $zip->locateName('[Content_Types].xml') !== false && $zip->locateName($entries[$extension]) !== false;
        } finally {
            $zip->close();
        }
    }

    public function mime(UploadedFile $file): string
    {
        return MimeTypes::getDefault()->guessMimeType($file->getPathname()) ?? 'application/octet-stream';
    }
}

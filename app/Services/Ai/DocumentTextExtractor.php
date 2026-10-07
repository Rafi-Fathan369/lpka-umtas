<?php

namespace App\Services\Ai;

use App\Models\SubmissionFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class DocumentTextExtractor
{
    public function extract(SubmissionFile $file): string
    {
        $disk = Storage::disk('submissions');
        if (strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION)) !== 'docx'
            || ! in_array($file->mime_type, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)
            || ! preg_match('/^submissions\/'.$file->submission_id.'\/[A-Za-z0-9_-]+\/[A-Za-z0-9_-]+\.(docx|zip)$/D', $file->file_path)
            || basename($file->file_path) !== $file->stored_name
            || ! $disk->exists($file->file_path) || ! class_exists(ZipArchive::class)) {
            throw new RuntimeException('UNSUPPORTED_DOCUMENT');
        }
        $bytes = $disk->size($file->file_path);
        if ($bytes < 1 || $bytes !== (int) $file->file_size || $bytes > AiLimits::get('document_bytes', 5242880, 10485760)) {
            throw new RuntimeException('DOCUMENT_LIMIT');
        }
        $path = $disk->path($file->file_path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! in_array($mime, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)) {
            throw new RuntimeException('UNSUPPORTED_DOCUMENT');
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('UNSUPPORTED_DOCUMENT');
        }
        try {
            $expanded = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if (! $entry || preg_match('/vba|activeX|embeddings|\.(exe|dll|com|bat|cmd|sh|ps1|php|phtml|js|vbs|msi|scr|jar)$|(?:^|\/)\.\.(?:\/|$)|^\//i', $entry['name'])) {
                    throw new RuntimeException('UNSUPPORTED_DOCUMENT');
                }
                $expanded += $entry['size'];
                if ($expanded > 20971520 || $entry['size'] > max(1, $entry['comp_size']) * 100) {
                    throw new RuntimeException('DOCUMENT_LIMIT');
                }
            }
            if ($zip->numFiles > 200 || $zip->locateName('[Content_Types].xml') === false || $zip->locateName('word/vbaProject.bin') !== false) {
                throw new RuntimeException('UNSUPPORTED_DOCUMENT');
            }
            $stat = $zip->statName('word/document.xml');
            if (! $stat || $stat['size'] > 1048576 || $stat['size'] > max(1, $stat['comp_size']) * 100) {
                throw new RuntimeException('DOCUMENT_LIMIT');
            }
            $xml = $zip->getFromName('word/document.xml');
            if (! is_string($xml) || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
                throw new RuntimeException('UNSUPPORTED_DOCUMENT');
            }
            $previous = libxml_use_internal_errors(true);
            try {
                $document = new \DOMDocument;
                if (! $document->loadXML($xml, LIBXML_NONET)) {
                    throw new RuntimeException('UNSUPPORTED_DOCUMENT');
                }
                $paragraphs = [];
                foreach ($document->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'p') as $paragraph) {
                    $paragraphs[] = $paragraph->textContent;
                }
                $text = trim(implode("\n", $paragraphs));
                if ($text === '' || mb_strlen($text) > AiLimits::get('context_chars', 12000, 20000) - 2000) {
                    throw new RuntimeException('DOCUMENT_LIMIT');
                }

                return $text;
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        } finally {
            $zip->close();
        }
    }
}

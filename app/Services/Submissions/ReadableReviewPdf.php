<?php

namespace App\Services\Submissions;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use Symfony\Component\Process\Process;

class ReadableReviewPdf
{
    /**
     * Expand compressed object tables only in an ephemeral private copy.
     *
     * @template T
     *
     * @param  Closure(EndorsementPdf, int): T  $callback
     * @return T
     */
    public function read(string $source, Closure $callback): mixed
    {
        $directory = null;
        try {
            $pdf = new EndorsementPdf;
            try {
                $pages = $pdf->setSourceFile($source);
            } catch (CrossReferenceException $exception) {
                if ($exception->getCode() !== CrossReferenceException::COMPRESSED_XREF) {
                    throw $exception;
                }
                $directory = storage_path('framework/pdf-review/'.bin2hex(random_bytes(20)));
                File::makeDirectory($directory, 0700, true);
                $output = $directory.'/readable.pdf';
                $process = new Process([(string) config('document-review.qpdf_binary'), '--object-streams=disable', '--stream-data=preserve', '--', $source, $output]);
                $process->setTimeout(30);
                $process->disableOutput();
                $process->start();
                while ($process->isRunning()) {
                    $process->checkTimeout();
                    clearstatcache(true, $output);
                    if (is_file($output) && filesize($output) > 80 * 1024 * 1024) {
                        $process->stop(0);
                    }
                    usleep(50000);
                }
                // QPDF exit 3 means completed with warnings. FPDI must still parse it.
                clearstatcache(true, $output);
                if (! in_array($process->getExitCode(), [0, 3], true) || ! is_file($output) || filesize($output) > 80 * 1024 * 1024) {
                    throw new \RuntimeException('PDF normalization failed');
                }
                $pdf = new EndorsementPdf;
                $pages = $pdf->setSourceFile($output);
            }
        } catch (\Exception) {
            $pdf->cleanUp();
            if ($directory !== null && is_dir($directory)) {
                File::delete($directory.'/readable.pdf');
                @rmdir($directory);
            }
            throw ValidationException::withMessages(['file' => 'PDF belum dapat diproses. Pastikan PDF tidak terkunci dan dukungan PDF server tersedia. Koreksi Anda belum dikirim.']);
        }
        try {
            return $callback($pdf, $pages);
        } finally {
            $pdf->cleanUp();
            if ($directory !== null && is_dir($directory)) {
                File::delete($directory.'/readable.pdf');
                @rmdir($directory);
            }
        }
    }
}

<?php

namespace App\Actions\Submissions;

use App\Http\Requests\Submissions\EndorseDocumentRequest;
use App\Models\SigningAsset;
use App\Models\Submission;
use App\Models\SubmissionDocumentEndorsement;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\DocumentEndorsement;
use App\Services\Submissions\EndorsementPdf;
use App\Services\Submissions\ReadableReviewPdf;
use App\Services\Submissions\SigningAssets;
use App\Services\Submissions\SubmissionPdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class EndorseDocumentAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, Submission $submission, SubmissionFile $file, array $data): SubmissionDocumentEndorsement
    {
        $request = new EndorseDocumentRequest;
        $data = Validator::make($data, $request->rules(), $request->messages())->validate();
        $written = [];
        try {
            return DB::transaction(function () use ($actor, $submission, $file, $data, &$written): SubmissionDocumentEndorsement {
                $actor = $actor->fresh();
                abort_unless($actor instanceof User, 403);
                $submission = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
                $file = SubmissionFile::whereKey($file->id)->lockForUpdate()->firstOrFail();
                $approval = app(DocumentEndorsement::class)->approval($actor, $submission, $file);
                abort_unless($approval !== null, 403);
                $source = app(SubmissionPdf::class)->path($submission, $file);
                $digest = hash_file('sha256', $source);
                abort_unless(hash_equals($data['expected_sha256'], (string) $digest), 409, 'Isi PDF berubah. Muat ulang dokumen.');
                $hashData = $data;
                $hash = hash('sha256', json_encode([$submission->id, $file->id, $approval->id, $hashData], JSON_THROW_ON_ERROR));
                $existing = SubmissionDocumentEndorsement::where('request_key', $data['request_key'])->first();
                if ($existing) {
                    abort_unless($existing->getAttribute('signer_id') === $actor->id && hash_equals($existing->getAttribute('request_hash'), $hash), 409);

                    return $existing;
                }
                abort_if(SubmissionDocumentEndorsement::where('submission_file_id', $file->id)->where('submission_approval_id', $approval->id)->exists(), 409, 'Salinan untuk keputusan ini sudah disimpan. Gunakan dokumen yang tersedia.');
                $assets = ['signature' => app(SigningAssets::class)->resolve($actor, (int) $data['signature_asset_id'], 'signature')];
                if (isset($data['stamp_asset_id'])) {
                    $assets['stamp'] = app(SigningAssets::class)->resolve($actor, (int) $data['stamp_asset_id'], 'stamp');
                }
                $base = app(DocumentEndorsement::class)->base($submission, $file, $approval);
                if ($base !== null) {
                    abort_unless(hash_equals((string) $base->getAttribute('source_sha256'), (string) $digest), 409, 'Versi sumber salinan tidak sesuai.');
                    $source = app(DocumentEndorsement::class)->path($base);
                }

                return app(ReadableReviewPdf::class)->read($source, function (EndorsementPdf $pdf, int $pages) use ($actor, $submission, $file, $approval, $base, $digest, $hash, $data, $assets, &$written): SubmissionDocumentEndorsement {
                    if ($pages > 300 || $pdf->hasInteractiveForm()) {
                        throw ValidationException::withMessages(['file' => 'Tanda tangan gambar memerlukan PDF biasa maksimal 300 halaman. Dokumen ini memiliki formulir atau tanda tangan digital sebelumnya; gunakan PDF sumber yang belum ditandatangani. Dokumen asli tetap tersimpan.']);
                    }
                    $placements = $images = [];
                    $disk = Storage::disk('submissions');
                    foreach (['signature', 'stamp'] as $kind) {
                        $image = $assets[$kind] ?? null;
                        if (! $image instanceof SigningAsset) {
                            continue;
                        }
                        $placement = ['page' => (int) $data[$kind.'_page'], 'x' => (float) $data[$kind.'_x'], 'y' => (float) $data[$kind.'_y'], 'w' => (float) $data[$kind.'_w'], 'h' => (float) $data[$kind.'_h']];
                        if ($placement['page'] > $pages || $placement['x'] + $placement['w'] > 1.00001 || $placement['y'] + $placement['h'] > 1.00001) {
                            throw ValidationException::withMessages([$kind => 'Letakkan seluruh gambar di dalam halaman PDF yang tersedia.']);
                        }
                        $images[$kind] = (string) $image->getAttribute('file_path');
                        $placements[$kind] = $placement;
                    }
                    try {
                        $pdf->SetAutoPageBreak(false);
                        for ($page = 1; $page <= $pages; $page++) {
                            $template = $pdf->importPage($page);
                            $size = $pdf->getTemplateSize($template);
                            if (! is_array($size) || ! isset($size['width'], $size['height'], $size['orientation']) || $size['width'] > 1500 || $size['height'] > 1500) {
                                throw new \RuntimeException('Unsupported page size');
                            }
                            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                            $pdf->useTemplate($template);
                            foreach ($images as $kind => $relative) {
                                $p = $placements[$kind] ?? null;
                                if ($p === null) {
                                    throw new \RuntimeException('Missing image placement');
                                }
                                if ((int) $p['page'] !== $page) {
                                    continue;
                                }
                                $imageSize = getimagesize($disk->path($relative));
                                if (! $imageSize) {
                                    throw new \RuntimeException('Invalid image');
                                }
                                $boxW = $p['w'] * $size['width'];
                                $boxH = $p['h'] * $size['height'];
                                $scale = min($boxW / $imageSize[0], $boxH / $imageSize[1]);
                                $w = $imageSize[0] * $scale;
                                $h = $imageSize[1] * $scale;
                                $pdf->Image($disk->path($relative), $p['x'] * $size['width'] + ($boxW - $w) / 2, $p['y'] * $size['height'] + ($boxH - $h) / 2, $w, $h);
                            }
                        }
                        $bytes = $pdf->Output('S');
                    } catch (\Exception) {
                        throw ValidationException::withMessages(['file' => 'Salinan PDF tidak dapat dibuat. Gunakan PDF biasa yang tidak terkunci.']);
                    }
                    $output = 'endorsements/'.$submission->id.'/'.bin2hex(random_bytes(20)).'.pdf';
                    $written[] = $output;
                    if (! $disk->put($output, $bytes, ['visibility' => 'private'])) {
                        throw new \RuntimeException('Penyimpanan PDF gagal.');
                    }
                    $record = SubmissionDocumentEndorsement::create(['submission_id' => $submission->id, 'submission_file_id' => $file->id, 'submission_approval_id' => $approval->id, 'signer_id' => $actor->id,
                        'request_key' => $data['request_key'], 'request_hash' => $hash, 'source_endorsement_id' => $base?->id, 'signature_asset_id' => $assets['signature']->id, 'stamp_asset_id' => ($assets['stamp'] ?? null)?->id, 'source_sha256' => $digest, 'file_sha256' => hash('sha256', $bytes), 'file_path' => $output, 'file_size' => strlen($bytes),
                        'signature_path' => $images['signature'], 'stamp_path' => $images['stamp'] ?? null, 'placements' => $placements, 'created_at' => now()]);
                    $submission->histories()->create(['user_id' => $actor->id, 'action' => 'DOCUMENT_ENDORSED', 'from_status' => $submission->status, 'to_status' => $submission->status]);
                    app(AuditRecorder::class)->record('SUBMISSION_PDF_ENDORSED', $actor, $record, $submission->division_id);

                    return $record;
                });
            });
        } catch (Throwable $exception) {
            foreach ($written as $path) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}

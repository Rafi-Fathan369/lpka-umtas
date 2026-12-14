<?php

namespace App\Actions\Correspondence;

use App\Actions\Submissions\UploadSubmissionFileAction;
use App\Enums\ServiceFormProfile;
use App\Models\Submission;
use App\Services\Audit\AuditRecorder;
use App\Services\Correspondence\CorrespondenceIntake;
use App\Services\Correspondence\LetterNotifier;
use App\Services\Correspondence\LetterReceipt;
use App\Services\Submissions\RequirementUploadValidator;
use App\Services\Submissions\TrackingCodeGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReceiveLetterAction
{
    /** @param array<string, mixed> $data */
    public function execute(array $data, UploadedFile $pdf): LetterReceipt
    {
        $path = null;
        try {
            return DB::transaction(function () use ($data, $pdf, &$path): LetterReceipt {
                $service = app(CorrespondenceIntake::class)->service(true);
                if (! $service) {
                    throw ValidationException::withMessages(['file' => 'Layanan Kirim Surat belum tersedia. Hubungi LPKA.']);
                }
                $validated = app(CorrespondenceIntake::class)->validate($data);
                $requirement = $service->requirements()->firstOrFail();
                try {
                    app(RequirementUploadValidator::class)->validate($service, [$requirement->id => $pdf], true);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['file' => array_merge(...array_values($exception->errors()))]);
                }
                $secret = bin2hex(random_bytes(32));
                // The public sender snapshot is authoritative; selecting an organization/account grants no private ownership.
                $root = Submission::create(['service_type_id' => $service->id, 'division_id' => $service->division_id, 'tracking_code' => app(TrackingCodeGenerator::class)->generate(ServiceFormProfile::CORRESPONDENCE), 'form_profile' => 'CORRESPONDENCE', 'submission_method' => 'INTERNAL', 'status' => 'DRAFT', 'is_confidential' => false, 'title' => $validated['subject'], 'description' => $validated['note'] ?? null, 'guest_name' => $validated['sender_name'], 'guest_nim' => $validated['nim'] ?? null, 'guest_email' => $validated['email'] ?? null, 'guest_phone' => $validated['phone'] ?? null, 'ormawa_id' => $validated['ormawa_id'] ?? null, 'submitter_label' => $validated['organization_name']]);
                $root->histories()->create(['action' => 'CREATED', 'to_status' => 'DRAFT']);
                $path = app(UploadSubmissionFileAction::class)->execute($root, $requirement->id, $pdf, null)->file_path;
                $letter = $root->letterDetail()->create(['sender_origin' => $validated['sender_origin'], 'organization_name' => $validated['organization_name'], 'tracking_secret_hash' => hash('sha256', $secret)]);
                $root->update(['status' => 'SUBMITTED', 'submitted_at' => now()]);
                $root->histories()->create(['action' => 'LETTER_RECEIVED', 'from_status' => 'DRAFT', 'to_status' => 'SUBMITTED']);
                app(AuditRecorder::class)->record('LETTER_RECEIVED', null, $letter, $root->division_id);
                app(LetterNotifier::class)->received($root);

                return new LetterReceipt($root->tracking_code, $secret, $root->getAttribute('submitted_at')->toIso8601String());
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}

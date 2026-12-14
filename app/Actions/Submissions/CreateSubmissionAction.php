<?php

namespace App\Actions\Submissions;

use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\RequirementUploadValidator;
use App\Services\Submissions\SubmissionLetterTypes;
use App\Services\Submissions\SubmissionProfileRules;
use App\Services\Submissions\TrackingCodeGenerator;
use App\Services\Users\AccountProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateSubmissionAction
{
    public function __construct(private TrackingCodeGenerator $tracking, private RequirementUploadValidator $validator, private UploadSubmissionFileAction $upload, private SubmitSubmissionAction $submit) {}

    /** @param array<string, mixed> $data
     * @param  array<int|string, UploadedFile>  $uploads
     */
    public function execute(ServiceType $service, array $data, array $uploads, ?User $actor, bool $submit): Submission
    {
        if ($actor) {
            Gate::forUser($actor)->authorize('create', Submission::class);
        }
        $paths = [];
        try {
            return DB::transaction(function () use ($service, $data, $uploads, $actor, $submit, &$paths): Submission {
                $service = ServiceType::whereKey($service->id)->lockForUpdate()->firstOrFail();
                if (! $service->isAvailable() || ! $service->acceptsInternalSubmissions() || (! $actor && ! $service->allow_guest)) {
                    throw ValidationException::withMessages(['service_type_id' => 'Layanan tidak tersedia untuk pengajuan ini.']);
                }
                $submit = ! $actor || $submit;
                if ($actor && $submit) {
                    app(AccountProfile::class)->assertReady($actor->fresh(), $service);
                }
                $profileRules = app(SubmissionProfileRules::class);
                $profileRules->assertLpjRequirements($service);
                $metadata = $profileRules->metadata($service->form_profile, $data, $actor, $submit);
                $metadata += app(SubmissionLetterTypes::class)->metadata($service->collect_letter_type, $data, $submit);
                $this->validator->validate($service, $uploads, $submit);
                $attributes = array_intersect_key($data, array_flip(['title', 'description']));
                if (! $actor) {
                    $attributes += array_intersect_key($data, array_flip(['guest_name', 'guest_nim', 'guest_study_program', 'guest_faculty', 'guest_email', 'guest_phone']));
                }
                $submission = Submission::create($attributes + $metadata + [
                    'user_id' => $actor?->id, 'service_type_id' => $service->id, 'division_id' => $service->division_id,
                    'tracking_code' => $this->tracking->generate(), 'status' => 'DRAFT', 'is_confidential' => $service->is_confidential,
                    'form_profile' => $service->form_profile, 'submission_method' => $service->submission_method,
                    'requires_letter_type' => $service->collect_letter_type,
                ]);
                $submission->histories()->create(['user_id' => $actor?->id, 'action' => 'CREATED', 'to_status' => 'DRAFT']);
                foreach ($uploads as $id => $file) {
                    $paths[] = $this->upload->execute($submission, (int) $id, $file, $actor)->file_path;
                }

                return $submit ? $this->submit->execute($submission, $actor) : $submission;
            });
        } catch (Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('submissions')->delete($path);
            }
            throw $e;
        }
    }
}

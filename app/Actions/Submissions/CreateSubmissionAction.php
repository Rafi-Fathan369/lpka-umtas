<?php

namespace App\Actions\Submissions;

use App\Models\ProposalFollowUp;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\ProposalLpjConfiguration;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\RequirementUploadValidator;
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
    public function execute(ServiceType $service, array $data, array $uploads, ?User $actor, bool $submit, ?Submission $proposal = null): Submission
    {
        if ($actor) {
            Gate::forUser($actor)->authorize('create', Submission::class);
        }
        $paths = [];
        try {
            return DB::transaction(function () use ($service, $data, $uploads, $actor, $submit, $proposal, &$paths): Submission {
                $service = ServiceType::whereKey($service->id)->lockForUpdate()->firstOrFail();
                if (ServiceType::where('lpj_service_type_id', $service->id)->exists() || ProposalFollowUp::where('lpj_service_type_id', $service->id)->exists()) {
                    if (! $actor || ! $proposal || DB::transactionLevel() < 2 || $proposal->proposalFollowUp?->lpj_service_type_id !== $service->id) {
                        throw ValidationException::withMessages(['service_type_id' => 'Unggah LPJ melalui proposal asal setelah tanggal kegiatan diverifikasi.']);
                    }
                    Gate::forUser($actor)->authorize('uploadLpj', $proposal);
                }
                if (! $service->isAvailable() || ! $service->acceptsInternalSubmissions() || (! $actor && ! $service->allow_guest)) {
                    throw ValidationException::withMessages(['service_type_id' => 'Layanan tidak tersedia untuk pengajuan ini.']);
                }
                $submit = ! $actor || $submit;
                if ($actor && $submit) {
                    app(AccountProfile::class)->assertReady($actor->fresh(), $service);
                }
                $profileRules = app(SubmissionProfileRules::class);
                $profileRules->assertLpjRequirements($service);
                $metadata = $profileRules->metadata($service->form_profile, $data, $actor, $submit, (bool) $service->getAttribute('proposal_v5_enabled'));
                $this->validator->validate($service, $uploads, $submit);
                $attributes = array_intersect_key($data, array_flip(['title', 'description']));
                if (! $actor) {
                    $attributes += array_intersect_key($data, array_flip(['guest_name', 'guest_nim', 'guest_study_program', 'guest_faculty', 'guest_email', 'guest_phone']));
                }
                $submission = Submission::create($attributes + $metadata + [
                    'user_id' => $actor?->id, 'service_type_id' => $service->id, 'division_id' => $service->division_id,
                    'tracking_code' => $this->tracking->generate(), 'status' => 'DRAFT', 'is_confidential' => $service->is_confidential,
                    'form_profile' => $service->form_profile, 'submission_method' => $service->submission_method,
                ]);
                $submission->histories()->create(['user_id' => $actor?->id, 'action' => 'CREATED', 'to_status' => 'DRAFT']);
                if ($service->getAttribute('proposal_v5_enabled')) {
                    app(ProposalV5::class)->assertConfiguration($service);
                    abort_unless($actor instanceof User, 403);
                    $submission->forceFill(['proposal_v5' => true, 'proposal_direct_allowed' => (bool) $service->getAttribute('proposal_direct_allowed'),
                        'proposal_division_allowed' => (bool) $service->getAttribute('proposal_division_allowed')])->save();
                }
                if ($service->proposal_lpj_enabled) {
                    app(ProposalLpjConfiguration::class)->assertValid($service);
                    $submission->proposalFollowUp()->forceCreate(['lpj_service_type_id' => $service->lpj_service_type_id, 'deadline_days' => $service->lpj_deadline_days]);
                }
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

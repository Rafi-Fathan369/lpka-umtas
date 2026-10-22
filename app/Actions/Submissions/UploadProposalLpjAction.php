<?php

namespace App\Actions\Submissions;

use App\Enums\ServiceFormProfile;
use App\Models\ProposalFollowUp;
use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadProposalLpjAction
{
    public function execute(Submission $proposal, User $actor, UploadedFile $file): Submission
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($proposal, $actor, $file, &$paths): Submission {
                $proposal = Submission::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
                $followUp = $proposal->proposalFollowUp()->lockForUpdate()->firstOrFail();
                $proposal->setRelation('proposalFollowUp', $followUp);
                Gate::forUser($actor)->authorize('uploadLpj', $proposal);
                $service = ServiceType::whereKey($followUp->lpj_service_type_id)->lockForUpdate()->firstOrFail();
                if ($service->form_profile !== ServiceFormProfile::LPJ || $service->division_id !== $proposal->division_id || $service->is_confidential || $service->allow_guest || ! $service->isAvailable() || ! $service->workflowSteps()->exists()) {
                    throw ValidationException::withMessages(['file' => 'Konfigurasi layanan LPJ perlu diperiksa pengelola.']);
                }
                app(SubmissionProfileRules::class)->assertLpjRequirements($service);
                $requirement = $service->requirements()->sole();
                $lpj = app(CreateSubmissionAction::class)->execute($service, ['title' => $proposal->title, 'description' => 'LPJ untuk '.$proposal->tracking_code,
                    'activity_date' => $followUp->actual_end_date->format('Y-m-d')], [$requirement->id => $file], $actor, true, $proposal);
                $paths = $lpj->files()->pluck('file_path')->all();
                ProposalFollowUp::whereKey($followUp->id)->update(['lpj_submission_id' => $lpj->id, 'updated_at' => now()]);
                $proposal->histories()->create(['user_id' => $actor->id, 'action' => 'PROPOSAL_LPJ_LINKED', 'from_status' => $proposal->status, 'to_status' => $proposal->status,
                    'notes' => 'LPJ '.$lpj->tracking_code.' dikirim'.($lpj->fresh()->getAttribute('submitted_at')->greaterThan($followUp->due_at) ? ' terlambat.' : ' tepat waktu.')]);
                app(AuditRecorder::class)->record('PROPOSAL_LPJ_LINKED', $actor, $proposal, $proposal->division_id);

                return $lpj;
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}

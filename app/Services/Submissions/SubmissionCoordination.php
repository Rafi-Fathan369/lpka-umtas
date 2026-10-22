<?php

namespace App\Services\Submissions;

use App\Models\Submission;
use App\Models\SubmissionAdminFollowUp;
use App\Models\SubmissionApproval;
use App\Models\User;
use App\Notifications\SubmissionWorkflowNotification;
use Illuminate\Support\Facades\Gate;

class SubmissionCoordination
{
    public function administrators(Submission $submission, string $event): void
    {
        foreach (User::role('super_admin')->where('is_active', true)->whereNotNull('email_verified_at')->get() as $user) {
            if (app(ProposalV5::class)->administrator($user) && Gate::forUser($user)->allows('view', $submission)) {
                $user->notify(new SubmissionWorkflowNotification($event, $submission->id, $submission->status, 'Pengajuan memerlukan tindak lanjut administrasi. Buka pengajuan untuk melihat instruksi.'));
            }
        }
    }

    public function fromApproval(Submission $submission, SubmissionApproval $approval): SubmissionAdminFollowUp
    {
        $task = $submission->adminFollowUps()->firstOrCreate(['submission_approval_id' => $approval->id], ['kind' => $approval->decision, 'status' => 'PENDING']);
        if ($task->wasRecentlyCreated) {
            $this->administrators($submission, 'head_follow_up');
        }

        return $task;
    }
}

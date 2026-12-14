<?php

namespace App\Actions\Submissions;

use App\Models\Submission;
use App\Models\SubmissionOutputFile;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReleaseSubmissionOutputAction
{
    public function execute(SubmissionOutputFile $file, User $actor, bool $released): void
    {
        DB::transaction(function () use ($file, $actor, $released): void {
            Submission::whereKey($file->submission_id)->lockForUpdate()->firstOrFail();
            $file = SubmissionOutputFile::whereKey($file->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('release', $file);
            if ($file->is_released === $released) {
                return;
            }
            DB::table('submission_output_files')->where('id', $file->id)->update(['is_released' => $released, 'updated_at' => now()]);
            app(AuditRecorder::class)->record('SUBMISSION_OUTPUT_RELEASE_CHANGED', $actor, $file, $file->submission->division_id, ['is_active' => $released]);
            $file->submission->histories()->create(['user_id' => $actor->id, 'action' => 'SUBMISSION_OUTPUT_RELEASE_CHANGED', 'from_status' => 'COMPLETED', 'to_status' => 'COMPLETED']);
        });
    }
}

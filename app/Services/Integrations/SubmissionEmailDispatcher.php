<?php

namespace App\Services\Integrations;

use App\Jobs\Integrations\SendSubmissionEmail;
use App\Models\Submission;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SubmissionEmailDispatcher
{
    public function __construct(private IntegrationLogRecorder $recorder) {}

    public function schedule(Submission $submission, string $event): void
    {
        if (config('integrations.email.enabled') !== true || ! $submission->user_id || ! in_array($event, IntegrationLogRecorder::EVENTS, true)) {
            return;
        }
        $historyId = $submission->histories()->latest('id')->value('id');
        if (! $historyId) {
            return;
        }
        $submissionId = $submission->id;
        $userId = $submission->user_id;
        DB::afterCommit(function () use ($submissionId, $userId, $historyId, $event): void {
            $logId = null;
            try {
                $subject = Submission::find($submissionId);
                if (! $subject || $subject->user_id !== $userId) {
                    return;
                }
                $log = $this->recorder->start('email', 'submission_notice', hash('sha256', 'email:'.$historyId.':'.$userId.':'.$event), $subject, metadata: ['event' => $event]);
                $logId = $log->id;
                if ($log->wasRecentlyCreated) {
                    Bus::dispatch(new SendSubmissionEmail($log->id));
                }
            } catch (Throwable) {
                // Delivery and queue failures cannot invalidate an already committed workflow decision.
                try {
                    if ($logId !== null) {
                        $this->recorder->fail($logId, 'QUEUE_UNAVAILABLE');
                    }
                } catch (Throwable) {
                    // A safe application event is still available if operational logging is unavailable.
                }
                Log::warning('INTEGRATION_DISPATCH_FAILED', ['integration' => 'email', 'code' => 'QUEUE_UNAVAILABLE']);
            }
        });
    }
}

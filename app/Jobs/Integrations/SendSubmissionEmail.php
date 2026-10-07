<?php

namespace App\Jobs\Integrations;

use App\DTOs\Integrations\IntegrationResult;
use App\Mail\SubmissionUpdateMail;
use App\Models\IntegrationLog;
use App\Models\Submission;
use App\Services\Integrations\IntegrationLogRecorder;
use App\Services\Integrations\IntegrationRegistry;
use App\Services\Integrations\IntegrationRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendSubmissionEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $integrationLogId)
    {
        $this->onQueue('integrations');
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(IntegrationRunner $runner, IntegrationRegistry $registry): void
    {
        $runner->execute($this->integrationLogId, function (IntegrationLog $log) use ($registry): IntegrationResult {
            if ($log->integration !== 'email' || $log->operation !== 'submission_notice' || ! $registry->state('email')->enabled) {
                return new IntegrationResult('SKIPPED', 'DISABLED');
            }
            $submission = $log->subject_type === 'Submission' ? Submission::find($log->subject_id) : null;
            $user = $submission?->user;
            $event = $log->metadata['event'] ?? null;
            if (! $submission || ! $user || ! $user->hasVerifiedEmail() || ! Gate::forUser($user)->allows('view', $submission)
                || ! in_array($event, IntegrationLogRecorder::EVENTS, true) || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                return new IntegrationResult('SKIPPED', 'RECIPIENT_UNAVAILABLE');
            }
            $mailer = config('integrations.email.mailer');
            if (! is_string($mailer)) {
                return new IntegrationResult('SKIPPED', 'DISABLED');
            }
            // The queued envelope contains no email, NIM, file, comment, title, or provider credential.
            Mail::mailer($mailer)->to($user->email)->send(new SubmissionUpdateMail);

            return new IntegrationResult;
        });
    }

    public function failed(?Throwable $exception): void
    {
        app(IntegrationLogRecorder::class)->fail($this->integrationLogId, 'JOB_FAILED');
    }
}

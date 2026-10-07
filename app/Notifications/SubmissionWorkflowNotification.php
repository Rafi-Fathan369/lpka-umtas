<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubmissionWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $event,
        public readonly int $submissionId,
        public readonly string $status,
        public readonly string $message,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'submission_id' => $this->submissionId,
            'status' => $this->status,
            'message' => $this->message,
            'url' => route('submissions.show', $this->submissionId),
        ];
    }
}

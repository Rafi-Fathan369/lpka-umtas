<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class InternalTaskNotification extends Notification
{
    public function __construct(public readonly int $taskId, public readonly string $event, public readonly string $message) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, int|string> */
    public function toDatabase(object $notifiable): array
    {
        return ['internal_task_id' => $this->taskId, 'event' => $this->event, 'message' => $this->message];
    }
}

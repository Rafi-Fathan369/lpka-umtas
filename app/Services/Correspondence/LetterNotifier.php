<?php

namespace App\Services\Correspondence;

use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionWorkflowNotification;

class LetterNotifier
{
    public function received(Submission $root): void
    {
        foreach (User::role('super_admin')->where('is_active', true)->get() as $actor) {
            if (app(LetterAccess::class)->manage($actor)) {
                $actor->notify(new SubmissionWorkflowNotification('letter_received', $root->id, $root->status, 'Surat masuk baru perlu ditinjau.'));
            }
        }
    }

    public function assigned(Submission $root, User $recipient): void
    {
        $recipient->notify(new SubmissionWorkflowNotification('letter_assigned', $root->id, $root->status, 'Ada disposisi surat untuk Anda.'));
    }
}

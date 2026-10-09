<?php

namespace App\Policies;

use App\Models\Agenda;
use App\Models\LetterDetail;
use App\Models\User;
use App\Services\Correspondence\LetterAccess;

class LetterDetailPolicy
{
    public function __construct(private LetterAccess $access) {}

    public function viewAny(User $actor): bool
    {
        return $this->access->inbox($actor);
    }

    public function view(User $actor, LetterDetail $letter): bool
    {
        return $this->access->view($actor, $letter->submission);
    }

    public function manage(User $actor, LetterDetail $letter): bool
    {
        return $this->access->manage($actor) && $this->view($actor, $letter);
    }

    public function verify(User $actor, LetterDetail $letter): bool
    {
        return $this->manage($actor, $letter) && $letter->submission->status === 'SUBMITTED' && ! $letter->verified_at;
    }

    public function classify(User $actor, LetterDetail $letter): bool
    {
        return $this->manage($actor, $letter) && in_array($letter->submission->status, ['SUBMITTED', 'IN_REVIEW'], true);
    }

    public function dispose(User $actor, LetterDetail $letter): bool
    {
        return $this->manage($actor, $letter) && $letter->submission->status === 'IN_REVIEW' && $letter->verified_at !== null;
    }

    public function process(User $actor, LetterDetail $letter): bool
    {
        return $this->handler($actor, $letter) && $letter->verified_at !== null && $letter->submission->status === 'IN_REVIEW' && ! $letter->processed_at && ! $letter->handled_at && ! $letter->currentDisposition?->handled_at;
    }

    public function handle(User $actor, LetterDetail $letter): bool
    {
        return $this->handler($actor, $letter) && $letter->submission->status === 'IN_REVIEW' && $letter->processed_at !== null && ! $letter->handled_at && ! $letter->currentDisposition?->handled_at;
    }

    public function complete(User $actor, LetterDetail $letter): bool
    {
        $recipient = $letter->currentDisposition?->recipient;

        $handled = $letter->currentDisposition
            ? $letter->currentDisposition->handled_at !== null && $recipient !== null && $this->access->assigned($recipient, $letter)
            : $letter->handled_at !== null;

        return $this->manage($actor, $letter) && $letter->submission->status === 'IN_REVIEW' && $letter->verified_at !== null && $letter->processed_at !== null && $handled;
    }

    private function handler(User $actor, LetterDetail $letter): bool
    {
        return $letter->currentDisposition ? $this->access->assigned($actor, $letter) : $this->manage($actor, $letter);
    }

    public function convert(User $actor, LetterDetail $letter): bool
    {
        return $this->manage($actor, $letter) && $actor->can('create', Agenda::class) && $letter->verified_at !== null;
    }
}

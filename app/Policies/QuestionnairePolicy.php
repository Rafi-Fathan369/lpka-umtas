<?php

namespace App\Policies;

use App\Models\Questionnaire;
use App\Models\User;

class QuestionnairePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessApplication() && $user->hasRole('super_admin') && $user->can('manage-questionnaires');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Questionnaire $questionnaire): bool
    {
        return $this->viewAny($user);
    }

    public function viewResults(User $user, Questionnaire $questionnaire): bool
    {
        return $this->viewAny($user);
    }

    public function answer(?User $user, Questionnaire $questionnaire): bool
    {
        return $questionnaire->isAvailable() && ($user === null || $user->canAccessApplication())
            && ($questionnaire->access_type === 'PUBLIC' || ($questionnaire->access_type === 'AUTHENTICATED' && $user !== null));
    }

    public function delete(User $user, Questionnaire $questionnaire): bool
    {
        return false;
    }
}

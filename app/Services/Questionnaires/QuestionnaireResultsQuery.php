<?php

namespace App\Services\Questionnaires;

use App\Models\Answer;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class QuestionnaireResultsQuery
{
    /** @return array<string, mixed> */
    public function execute(Questionnaire $questionnaire, User $actor): array
    {
        Gate::forUser($actor)->authorize('viewResults', $questionnaire);
        $questionnaire->load('questions.options');
        $choiceCounts = Answer::whereHas('response', fn ($query) => $query->where('questionnaire_id', $questionnaire->id))
            ->whereNotNull('option_id')->selectRaw('question_id, option_id, COUNT(*) as total')->groupBy('question_id', 'option_id')->get();
        $ratings = Answer::whereHas('response', fn ($query) => $query->where('questionnaire_id', $questionnaire->id))
            ->whereHas('question', fn ($query) => $query->where('question_type', 'rating'))->selectRaw('question_id, answer_text, COUNT(*) as total')->groupBy('question_id', 'answer_text')->get();

        return ['questionnaire' => $questionnaire, 'total' => $questionnaire->responses()->count(),
            'choiceCounts' => $choiceCounts->groupBy('question_id'), 'ratings' => $ratings->groupBy('question_id'),
            'responses' => $questionnaire->responses()->with(['user:id,name', 'answers.question', 'answers.option'])->latest('submitted_at')->latest('id')->paginate(20)];
    }
}

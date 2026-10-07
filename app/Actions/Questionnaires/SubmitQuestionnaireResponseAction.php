<?php

namespace App\Actions\Questionnaires;

use App\Models\Answer;
use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Services\Questionnaires\QuestionnaireAnswerValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubmitQuestionnaireResponseAction
{
    public function __construct(private QuestionnaireAnswerValidator $validator) {}

    /** @param array<string, mixed> $data */
    public function execute(Questionnaire $questionnaire, ?User $actor, array $data): QuestionnaireResponse
    {
        return DB::transaction(function () use ($questionnaire, $actor, $data): QuestionnaireResponse {
            $locked = Questionnaire::whereKey($questionnaire->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('answer', $locked);
            $locked->load('questions.options');
            if ($locked->questions->isEmpty()) {
                throw ValidationException::withMessages(['answers' => 'Kuesioner belum memiliki pertanyaan.']);
            }
            $validated = $this->validator->validate($locked, $data);
            $response = new QuestionnaireResponse;
            $response->questionnaire()->associate($locked);
            $response->user()->associate($actor);
            $response->fill(array_intersect_key($validated, array_flip(['respondent_name', 'respondent_email'])));
            $response->setAttribute('submitted_at', now());
            $response->save();
            foreach ($locked->questions as $question) {
                $value = $validated['answers'][$question->id] ?? null;
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }
                $values = $question->question_type === 'checkbox' ? $value : [$value];
                foreach ($values as $selected) {
                    $answer = new Answer;
                    $answer->response()->associate($response);
                    $answer->question()->associate($question);
                    $answer->fill($question->hasChoices() ? ['option_id' => (int) $selected] : ['answer_text' => (string) $selected]);
                    $answer->save();
                }
            }

            return $response;
        });
    }
}

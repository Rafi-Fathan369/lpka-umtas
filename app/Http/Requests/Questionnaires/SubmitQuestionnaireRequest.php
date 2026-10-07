<?php

namespace App\Http\Requests\Questionnaires;

use App\Models\Questionnaire;
use App\Services\Questionnaires\QuestionnaireAnswerValidator;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SubmitQuestionnaireRequest extends FormRequest
{
    public function questionnaire(): Questionnaire
    {
        $record = $this->route('questionnaire');
        abort_unless($record instanceof Questionnaire, 404);

        return $record;
    }

    public function authorize(): bool
    {
        $record = $this->questionnaire();
        abort_unless($record->isAvailable(), 404);
        if ($record->access_type === 'AUTHENTICATED' && $this->user() === null) {
            throw new AuthenticationException;
        }

        return Gate::allows('answer', $record);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(QuestionnaireAnswerValidator::class)->rules($this->questionnaire());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return app(QuestionnaireAnswerValidator::class)->messages();
    }
}

<?php

namespace App\Http\Requests\Ai;

use App\Models\Questionnaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AiQuestionnaireRequest extends FormRequest
{
    use RejectsAiValidation;

    public function authorize(): bool
    {
        return Gate::allows('useAi') && $this->route('questionnaire') instanceof Questionnaire && Gate::allows('viewResults', $this->route('questionnaire'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['include_text' => ['sometimes', 'boolean'], 'content' => ['prohibited'], 'question' => ['prohibited']];
    }
}

<?php

namespace App\Http\Requests\Questionnaires;

use App\Models\Question;
use App\Models\Questionnaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class QuestionnaireBuilderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('questionnaire');

        return $record instanceof Questionnaire && Gate::allows('update', $record);
    }

    public function operation(): string
    {
        $operation = $this->route('operation');
        abort_unless(is_string($operation), 404);

        return $operation;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = match ($this->operation()) {
            'add-question', 'update-question' => ['question_text' => ['required', 'string', 'max:5000'], 'question_type' => ['required', Rule::in(Question::TYPES)], 'is_required' => ['required', 'boolean'],
                'rating_min' => ['nullable', 'required_if:question_type,rating', 'integer', 'between:1,10'],
                'rating_max' => ['nullable', 'required_if:question_type,rating', 'integer', 'between:1,10', 'gte:rating_min']],
            'add-option', 'update-option' => ['option_text' => ['required', 'string', 'max:255']],
            'reorder-questions', 'reorder-options' => ['ordered_ids' => ['required', 'array', 'max:1000'], 'ordered_ids.*' => ['required', 'integer', 'distinct', 'min:1']],
            'delete-question', 'delete-option' => [],
            default => abort(404),
        };
        foreach (['id', 'questionnaire_id', 'question_id', 'sort_order', 'created_by'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'required_if' => 'Rentang nilai wajib diisi untuk skala penilaian.', 'in' => 'Tipe pertanyaan tidak tersedia.', 'between' => 'Nilai skala harus antara 1 dan 10.', 'gte' => 'Nilai maksimum tidak boleh lebih kecil dari nilai minimum.', 'distinct' => 'ID tidak boleh berulang.', 'prohibited' => 'Data ini ditentukan oleh server.'];
    }
}

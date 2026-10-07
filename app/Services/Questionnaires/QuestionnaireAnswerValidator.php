<?php

namespace App\Services\Questionnaires;

use App\Models\Questionnaire;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class QuestionnaireAnswerValidator
{
    /** @return array<string, mixed> */
    public function rules(Questionnaire $questionnaire): array
    {
        $questionnaire->loadMissing('questions.options');
        $ids = $questionnaire->questions->modelKeys();
        $rules = ['answers' => ['sometimes', 'array:'.implode(',', $ids)]];
        foreach ($questionnaire->questions as $question) {
            $key = 'answers.'.$question->id;
            $required = $question->is_required ? 'required' : 'nullable';
            $options = $question->options->modelKeys();
            $rules[$key] = match ($question->question_type) {
                'text' => [$required, 'string', 'max:1000'],
                'textarea' => [$required, 'string', 'max:10000'],
                'radio', 'select' => [$required, 'integer', Rule::in($options)],
                'checkbox' => [$required, 'array', 'max:'.count($options)],
                'rating' => [$required, 'integer', 'between:'.$question->rating_min.','.$question->rating_max],
                default => ['prohibited'],
            };
            if ($question->question_type === 'checkbox') {
                $rules[$key.'.*'] = ['required', 'integer', 'distinct', Rule::in($options)];
            }
        }
        $public = $questionnaire->access_type === 'PUBLIC';
        $rules['respondent_name'] = $public ? ['nullable', 'string', 'max:255'] : ['prohibited'];
        $rules['respondent_email'] = $public ? ['nullable', 'email', 'max:255'] : ['prohibited'];
        foreach (['questionnaire_id', 'user_id', 'response_id', 'submitted_at', 'created_by'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => 'Jawaban wajib diisi.', 'array' => 'Pilihan atau daftar pertanyaan tidak sesuai kuesioner.', 'integer' => 'Pilih nilai yang tersedia.', 'in' => 'Pilihan tidak termasuk dalam pertanyaan ini.', 'distinct' => 'Pilihan tidak boleh berulang.', 'between' => 'Nilai harus berada dalam rentang :min sampai :max.', 'max' => 'Jawaban melebihi batas :max.', 'email' => 'Alamat email tidak valid.', 'prohibited' => 'Data ini tidak boleh dikirim.', 'string' => 'Jawaban harus berupa teks.'];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function validate(Questionnaire $questionnaire, array $data): array
    {
        if (isset($data['answers']) && is_array($data['answers'])) {
            $data['answers'] = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $data['answers']);
        }

        return Validator::make($data, $this->rules($questionnaire), $this->messages())->validate();
    }
}

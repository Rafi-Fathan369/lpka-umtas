<?php

namespace App\Http\Requests\Questionnaires;

use App\Models\Questionnaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveQuestionnaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('questionnaire');

        return $record instanceof Questionnaire ? Gate::allows('update', $record) : Gate::allows('create', Questionnaire::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $record = $this->route('questionnaire');

        return ['title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('questionnaires', 'slug')->ignore($record instanceof Questionnaire ? $record->id : null)],
            'description' => ['nullable', 'string', 'max:10000'], 'access_type' => ['required', Rule::in(['PUBLIC', 'AUTHENTICATED'])],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), 'after_or_equal:starts_at')], 'is_active' => ['required', 'boolean'],
            'created_by' => ['prohibited'], 'id' => ['prohibited']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'unique' => 'Slug sudah digunakan.', 'after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.', 'in' => 'Jenis akses tidak tersedia.', 'prohibited' => 'Data ini ditentukan oleh server.'];
    }
}

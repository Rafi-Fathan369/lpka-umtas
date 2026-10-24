<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class VerifySubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && Gate::allows('verify', $submission);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['notes' => ['nullable', 'string', 'max:10000']];
    }

    public function messages(): array
    {
        return ['notes.max' => 'Catatan maksimal 10000 karakter.'];
    }
}

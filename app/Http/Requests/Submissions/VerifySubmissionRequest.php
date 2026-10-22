<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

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
        return ['notes' => ['nullable', 'string', 'max:10000'], 'proposal_route' => ['nullable', Rule::in(['head', 'division'])]];
    }

    public function messages(): array
    {
        return ['notes.max' => 'Catatan maksimal 10000 karakter.'];
    }
}

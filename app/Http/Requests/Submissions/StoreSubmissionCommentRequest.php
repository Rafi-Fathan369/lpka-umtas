<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use App\Models\SubmissionComment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreSubmissionCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && Gate::allows('create', [SubmissionComment::class, $submission])
            && ($this->input('visibility') !== 'INTERNAL' || Gate::allows('internal', [SubmissionComment::class, $submission]));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $submission = $this->route('submission');

        return ['body' => ['required', 'string', 'max:10000'], 'visibility' => ['required', Rule::in($submission instanceof Submission && $submission->isLetter() ? ['INTERNAL'] : ['APPLICANT', 'INTERNAL'])]];
    }

    public function messages(): array
    {
        return ['body.required' => 'Catatan wajib diisi.', 'body.max' => 'Catatan maksimal 10000 karakter.', 'visibility.in' => 'Visibilitas catatan tidak didukung.'];
    }
}

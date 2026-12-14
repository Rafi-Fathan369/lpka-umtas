<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use App\Services\Submissions\DocumentReviewInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveDocumentReviewRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        return route('submissions.document-review', [$this->route('submission'), $this->route('file')]);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('annotation_payload')) {
            $this->merge(['annotations' => json_decode((string) $this->input('annotation_payload'), true)]);
        }
    }

    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && Gate::allows('view', $submission);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(DocumentReviewInput::class)->rules();
    }
}

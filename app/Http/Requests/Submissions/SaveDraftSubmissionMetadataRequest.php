<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveDraftSubmissionMetadataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && Gate::allows('update', $submission);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'],
            'letter_type' => ['nullable', 'string', 'max:30'], 'requires_letter_type' => ['prohibited'],
            'activity_date' => ['nullable', 'date_format:Y-m-d'], 'ormawa_id' => ['nullable', 'integer'], 'submitter_type' => ['nullable', 'string', 'max:30'], 'submitter_label' => ['nullable', 'string', 'max:255'],
            'form_profile' => ['prohibited'], 'submission_method' => ['prohibited'], 'status' => ['prohibited'], 'service_type_id' => ['prohibited'], 'division_id' => ['prohibited'], 'user_id' => ['prohibited']];
    }
}

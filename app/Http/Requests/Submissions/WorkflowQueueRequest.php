<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WorkflowQueueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('reviewAny', Submission::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:150'], 'status' => ['nullable', Rule::in(['SUBMITTED', 'IN_REVIEW', 'REVISED', 'REVISION_REQUIRED', 'APPROVED', 'COMPLETED', 'REJECTED'])], 'scope' => ['nullable', Rule::in(['all', 'queue'])],
            'page' => ['nullable', 'integer', 'between:1,100000']];
    }
}

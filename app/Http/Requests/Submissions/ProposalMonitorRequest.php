<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProposalMonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('monitorProposals', Submission::class) || Gate::allows('viewAny', Submission::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['stage' => ['nullable', Rule::in(['approved', 'confirmation', 'verification', 'upload', 'due_soon', 'late', 'review', 'complete'])], 'q' => ['nullable', 'string', 'max:100']];
    }
}

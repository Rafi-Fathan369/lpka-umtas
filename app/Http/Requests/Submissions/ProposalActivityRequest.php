<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProposalActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proposal = $this->route('submission');

        return $proposal instanceof Submission && Gate::allows($this->input('operation') === 'confirm' ? 'confirmActivity' : 'verifyActivity', $proposal);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['operation' => ['required', Rule::in(['confirm', 'verify', 'correct'])], 'actual_end_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:2000'], 'due_at' => ['prohibited'], 'verified_by' => ['prohibited'], 'lpj_submission_id' => ['prohibited']];
    }
}

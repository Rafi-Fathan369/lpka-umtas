<?php

namespace App\Http\Requests\Submissions;

use App\Models\SubmissionAdminFollowUp;
use App\Models\User;
use App\Services\Submissions\ProposalV5;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && app(ProposalV5::class)->administrator($this->user());
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(array_keys(SubmissionAdminFollowUp::STATUSES))], 'notes' => ['nullable', 'string', 'max:10000'], 'expected_revision' => ['required', 'integer', 'min:0']];
    }
}

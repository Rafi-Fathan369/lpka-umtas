<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UploadProposalLpjRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proposal = $this->route('submission');

        return $proposal instanceof Submission && Gate::allows('uploadLpj', $proposal);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:20480'], 'service_type_id' => ['prohibited'], 'lpj_submission_id' => ['prohibited'], 'due_at' => ['prohibited']];
    }
}

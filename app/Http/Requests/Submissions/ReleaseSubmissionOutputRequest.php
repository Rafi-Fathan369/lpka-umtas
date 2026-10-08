<?php

namespace App\Http\Requests\Submissions;

use App\Models\SubmissionOutputFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReleaseSubmissionOutputRequest extends FormRequest
{
    public function authorize(): bool
    {
        $file = $this->route('output');

        return $file instanceof SubmissionOutputFile && Gate::allows('release', $file);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['is_released' => ['required', 'boolean']];
    }
}

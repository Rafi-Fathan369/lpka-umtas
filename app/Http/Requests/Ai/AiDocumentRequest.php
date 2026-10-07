<?php

namespace App\Http\Requests\Ai;

use App\Models\SubmissionFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AiDocumentRequest extends FormRequest
{
    use RejectsAiValidation;

    public function authorize(): bool
    {
        return Gate::allows('useAi') && $this->route('file') instanceof SubmissionFile && Gate::allows('download', $this->route('file'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['mode' => ['required', Rule::in(['document_summary', 'document_check'])], 'content' => ['prohibited'], 'path' => ['prohibited'], 'question' => ['prohibited']];
    }
}

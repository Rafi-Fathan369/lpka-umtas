<?php

namespace App\Http\Requests\Ai;

use App\Services\Ai\KnowledgeCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class KnowledgeSourceRequest extends FormRequest
{
    use RejectsAiValidation;

    public function authorize(): bool
    {
        return Gate::allows('manageAi');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['source_type' => ['required', Rule::in(KnowledgeCatalog::TYPES)], 'source_id' => ['required', 'integer', 'min:1'], 'is_active' => ['required', 'boolean'],
            'index_now' => ['sometimes', 'boolean'], 'content' => ['prohibited'], 'url' => ['prohibited'], 'visibility' => ['prohibited'], 'api_key' => ['prohibited']];
    }
}

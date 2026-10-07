<?php

namespace App\Http\Requests\Integrations;

use App\Models\IntegrationLog;
use App\Services\Integrations\IntegrationLogRecorder;
use App\Services\Integrations\IntegrationRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class IntegrationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', IntegrationLog::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['integration' => ['nullable', Rule::in(array_keys(IntegrationRegistry::NAMES))],
            'status' => ['nullable', Rule::in(['PENDING', 'SUCCESS', 'FAILED', 'SKIPPED'])],
            'operation' => ['nullable', Rule::in(array_merge(...array_values(IntegrationLogRecorder::OPERATIONS)))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('date_from'), 'after_or_equal:date_from')]];
    }
}

<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ServiceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', ServiceType::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:150'], 'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'archived'])], 'readiness' => ['nullable', Rule::in(['ready', 'configuration'])],
            'access' => ['nullable', Rule::in(['guest', 'account', 'external'])],
            'page' => ['nullable', 'integer', 'between:1,100000']];
    }
}

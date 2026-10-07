<?php

namespace App\Http\Requests\Reporting;

use App\Models\ReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveReportTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('type');

        return $type instanceof ReportType ? Gate::allows('update', $type) : Gate::allows('create', ReportType::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->route('type');

        return ['code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('report_types', 'code')->ignore($type instanceof ReportType ? $type->id : null)],
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:5000'], 'is_active' => ['required', 'boolean']];
    }
}

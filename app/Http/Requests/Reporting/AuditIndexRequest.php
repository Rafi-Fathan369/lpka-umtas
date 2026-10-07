<?php

namespace App\Http\Requests\Reporting;

use App\Models\AuditLog;
use App\Services\Audit\AuditRecorder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AuditIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', AuditLog::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['date_from' => ['nullable', 'date_format:Y-m-d'], 'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('date_from'), 'after_or_equal:date_from')],
            'event' => ['nullable', Rule::in(AuditRecorder::EVENTS)], 'actor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'subject_type' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z]+$/'], 'division_id' => ['nullable', 'integer', 'exists:divisions,id']];
    }
}

<?php

namespace App\Http\Requests\Submissions;

use App\Models\SubmissionContactSetting;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmissionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && SubmissionContactSetting::canManage($this->user());
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return ['operation' => ['required', Rule::in(['contact'])],
            'recipient_name' => ['required_if:operation,contact', 'nullable', 'string', 'max:150'],
            'contact_source' => ['prohibited'], 'recipient_id' => ['prohibited'],
            'phone' => ['required_if:operation,contact', 'nullable', 'string', 'max:40'],
            'default_message' => ['required_if:operation,contact', 'nullable', 'string', 'max:1000'],
            'is_active' => ['required_if:operation,contact', 'boolean'],
        ];
    }
}

<?php

namespace App\Http\Requests\Submissions;

use App\Models\User;
use App\Services\Submissions\ProposalV5;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmissionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && app(ProposalV5::class)->administrator($this->user()) && $this->user()->can('manage-settings');
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return ['operation' => ['required', Rule::in(['contact', 'proposal'])],
            'recipient_name' => ['required_if:operation,contact', 'nullable', 'string', 'max:150'],
            'contact_source' => ['prohibited'], 'recipient_id' => ['prohibited'],
            'phone' => ['required_if:operation,contact', 'nullable', 'string', 'max:40'],
            'default_message' => ['required_if:operation,contact', 'nullable', 'string', 'max:1000'],
            'is_active' => ['required_if:operation,contact', 'boolean'],
            'enabled' => ['required_if:operation,proposal', 'boolean'], 'direct' => ['required_if:operation,proposal', 'boolean'], 'division' => ['required_if:operation,proposal', 'boolean'],
            'service_type_id' => ['required_if:operation,proposal', 'integer']];
    }
}

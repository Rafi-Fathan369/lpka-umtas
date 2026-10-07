<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewDashboard', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED', 'APPROVED', 'REJECTED', 'COMPLETED'])],
            'service_type_id' => ['nullable', 'integer', 'min:1'],
            'submissions_page' => ['nullable', 'integer', 'min:1'],
            'queue_page' => ['nullable', 'integer', 'min:1'],
            'activity_page' => ['nullable', 'integer', 'min:1'],
            'notifications_page' => ['nullable', 'integer', 'min:1'],
            'divisions_page' => ['nullable', 'integer', 'min:1'],
            'services_page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['status.in' => 'Status pengajuan tidak dikenal.', 'integer' => ':attribute harus berupa bilangan bulat.', 'min' => ':attribute minimal :min.'];
    }
}

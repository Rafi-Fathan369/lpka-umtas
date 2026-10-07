<?php

namespace App\Http\Requests\Integrations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RequestProfileSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageIntegrations');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['integration' => ['required', Rule::in(['siakad', 'tracer'])], 'user_id' => ['required', 'integer', 'exists:users,id'],
            'request_id' => ['required', 'uuid'], 'nim' => ['prohibited'], 'role' => ['prohibited'], 'permissions' => ['prohibited'],
            'token' => ['prohibited'], 'base_url' => ['prohibited'], 'payload' => ['prohibited']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'exists' => 'Akun tidak ditemukan.', 'prohibited' => 'Data ini tidak dapat disertakan dalam permintaan integrasi.'];
    }
}

<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ServiceLifecycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->route('serviceType');

        return $service instanceof ServiceType && Gate::allows('update', $service);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->route('operation') === 'delete' ? ['confirm_change' => ['required', 'accepted']] : [];
    }

    public function messages(): array
    {
        return ['confirm_change.required' => 'Konfirmasi dampak penghapusan layanan terlebih dahulu.', 'confirm_change.accepted' => 'Konfirmasi dampak penghapusan layanan terlebih dahulu.'];
    }
}

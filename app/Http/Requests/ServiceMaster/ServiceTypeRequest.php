<?php

namespace App\Http\Requests\ServiceMaster;

use App\Enums\ServiceFormProfile;
use App\Enums\ServiceSubmissionMethod;
use App\Models\ServiceType;
use App\Rules\SafeExternalServiceUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ServiceTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->route('serviceType');

        return $service instanceof ServiceType
            ? Gate::allows('update', $service)
            : Gate::allows('create', ServiceType::class);
    }

    protected function prepareForValidation(): void
    {
        $service = $this->route('serviceType');
        // Preserve existing configuration when an older client omits the new fields.
        $this->mergeIfMissing([
            'is_public' => $service instanceof ServiceType ? $service->is_public : true,
            'submission_method' => $service instanceof ServiceType ? $service->submission_method->value : ServiceSubmissionMethod::INTERNAL->value,
            'external_url' => $service instanceof ServiceType ? $service->external_url : null,
            'external_cta_label' => $service instanceof ServiceType ? $service->external_cta_label : null,
            'form_profile' => $service instanceof ServiceType ? $service->form_profile->value : ServiceFormProfile::STANDARD->value,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $service = $this->route('serviceType');
        $id = $service instanceof ServiceType ? $service->id : null;

        return [
            'division_id' => ['present', 'nullable', 'integer', Rule::exists('divisions', 'id')],
            'code' => ['required', 'string', 'max:255', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('service_types', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('service_types', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'allow_guest' => ['required', 'boolean'],
            'is_confidential' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
            'submission_method' => ['required', Rule::enum(ServiceSubmissionMethod::class)],
            'external_url' => ['nullable', 'required_if:submission_method,'.ServiceSubmissionMethod::EXTERNAL_LINK->value, 'string', 'max:2048', new SafeExternalServiceUrl],
            'form_profile' => ['required', Rule::enum(ServiceFormProfile::class)],
            'external_cta_label' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi untuk formulir eksternal.',
            'submission_method.enum' => 'Jalur pengajuan tidak tersedia.',
            'division_id.exists' => 'Bagian yang dipilih tidak tersedia.',
            'code.unique' => 'Kode layanan sudah digunakan.',
            'slug.unique' => 'Slug layanan sudah digunakan.',
            'code.regex' => 'Kode hanya boleh berisi huruf kapital, angka, tanda hubung, dan garis bawah.',
            'slug.regex' => 'Slug harus berupa huruf kecil atau angka yang dipisahkan tanda hubung.',
            'boolean' => ':attribute harus bernilai ya atau tidak.',
            'max' => ':attribute melebihi batas :max.',
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $service = $this->route('serviceType');
            if ($service instanceof ServiceType && $this->boolean('is_confidential')
                && $service->workflowSteps()->where('role_key', '!=', 'kepala_bagian')->exists()) {
                $validator->errors()->add('is_confidential', 'Sebelum menjadikan layanan rahasia, atur semua tahap ke Kepala Bagian yang bertanggung jawab.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['division_id' => 'Bagian', 'code' => 'Kode', 'name' => 'Nama layanan', 'slug' => 'Slug', 'allow_guest' => 'Akses tamu', 'is_confidential' => 'Kerahasiaan', 'is_active' => 'Status aktif', 'submission_method' => 'Jalur pengajuan', 'external_url' => 'URL formulir eksternal'];
    }
}

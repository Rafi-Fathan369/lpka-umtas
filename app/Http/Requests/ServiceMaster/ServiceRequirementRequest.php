<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceRequirement;
use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ServiceRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $requirement = $this->route('requirement');
        $service = $this->route('serviceType');

        return $service instanceof ServiceType && Gate::allows('view', $service)
            && ($requirement instanceof ServiceRequirement
                ? Gate::allows('update', $requirement)
                : Gate::allows('create', ServiceRequirement::class));
    }

    /** @return array<string, list<string|\Stringable>> */
    public function rules(): array
    {
        $service = $this->route('serviceType');
        $requirement = $this->route('requirement');

        return [
            'service_type_id' => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'document_code' => ['required', 'string', 'max:255', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('service_requirements', 'document_code')
                    ->where('service_type_id', $service instanceof ServiceType ? $service->id : null)
                    ->ignore($requirement instanceof ServiceRequirement ? $requirement->id : null)],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_required' => ['required', 'boolean'],
            'allowed_extensions' => ['required', 'array', 'min:1', 'max:14'],
            'allowed_extensions.*' => ['required', 'string', 'distinct', Rule::in(ServiceRequirement::EXTENSIONS)],
            'max_size_mb' => ['required', 'numeric', 'min:0.01', 'max:999999.99', 'decimal:0,2'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'document_code.unique' => 'Kode dokumen sudah digunakan dalam layanan ini.',
            'document_code.regex' => 'Kode dokumen hanya boleh berisi huruf kapital, angka, tanda hubung, dan garis bawah.',
            'allowed_extensions.array' => 'Pilih ekstensi dokumen yang diizinkan.',
            'allowed_extensions.*.in' => 'Ekstensi dokumen tidak didukung.',
            'allowed_extensions.*.distinct' => 'Ekstensi dokumen tidak boleh berulang.',
            'service_type_id.prohibited' => 'Layanan induk ditentukan oleh alamat halaman.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'boolean' => ':attribute harus bernilai ya atau tidak.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'max_size_mb.decimal' => 'Ukuran maksimal mendukung hingga dua angka desimal.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Nama dokumen', 'document_code' => 'Kode dokumen', 'is_required' => 'Dokumen wajib', 'allowed_extensions' => 'Ekstensi', 'max_size_mb' => 'Ukuran maksimal', 'sort_order' => 'Urutan'];
    }
}

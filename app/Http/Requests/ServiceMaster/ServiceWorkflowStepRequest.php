<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ServiceWorkflowStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        $step = $this->route('workflowStep');
        $service = $this->route('serviceType');

        return $service instanceof ServiceType && Gate::allows('view', $service)
            && ($step instanceof ServiceWorkflowStep
                ? Gate::allows('update', $step)
                : Gate::allows('create', ServiceWorkflowStep::class));
    }

    /** @return array<string, list<string|\Stringable>> */
    public function rules(): array
    {
        $service = $this->route('serviceType');
        $step = $this->route('workflowStep');

        return [
            'service_type_id' => ['prohibited'],
            'step_order' => ['required', 'integer', 'min:1', 'max:4294967295',
                Rule::unique('service_workflow_steps', 'step_order')
                    ->where('service_type_id', $service instanceof ServiceType ? $service->id : null)
                    ->ignore($step instanceof ServiceWorkflowStep ? $step->id : null)],
            'role_key' => ['required', Rule::in(ServiceWorkflowStep::ROLES)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_required' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'step_order.unique' => 'Urutan tahap sudah digunakan dalam layanan ini.',
            'role_key.in' => 'Peran penanggung jawab tahap tidak didukung.',
            'service_type_id.prohibited' => 'Layanan induk ditentukan oleh alamat halaman.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'boolean' => ':attribute harus bernilai ya atau tidak.',
        ];
    }

    public function attributes(): array
    {
        return ['step_order' => 'Urutan tahap', 'role_key' => 'Penanggung jawab', 'name' => 'Nama tahap', 'is_required' => 'Tahap wajib'];
    }
}

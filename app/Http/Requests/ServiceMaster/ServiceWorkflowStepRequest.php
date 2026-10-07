<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceType;
use App\Models\ServiceWorkflowStep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $service = $this->route('serviceType');
            $step = $this->route('workflowStep');
            if (! $service instanceof ServiceType || $validator->errors()->isNotEmpty()) {
                return;
            }
            if ($service->is_confidential && $this->input('role_key') !== 'kepala_bagian') {
                $validator->errors()->add('role_key', 'Alur layanan rahasia hanya dapat ditangani Kepala Bagian yang berwenang.');
            }
            if ($service->submissions()->whereIn('status', ['SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED'])->exists()) {
                $validator->errors()->add('step_order', 'Alur tidak dapat diubah selama layanan memiliki pengajuan yang sedang diproses.');
            }
            if ($step instanceof ServiceWorkflowStep && ($step->currentSubmissions()->exists() || $step->approvals()->exists())
                && ($this->integer('step_order') !== $step->step_order || $this->input('role_key') !== $step->role_key)) {
                $validator->errors()->add('step_order', 'Tahap yang sudah memiliki pengajuan atau keputusan tidak dapat dipindahkan atau diganti perannya.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['step_order' => 'Urutan tahap', 'role_key' => 'Penanggung jawab', 'name' => 'Nama tahap', 'is_required' => 'Tahap wajib'];
    }
}

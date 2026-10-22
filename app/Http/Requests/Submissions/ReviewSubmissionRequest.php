<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReviewSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && ! ($submission->getAttribute('proposal_v5') && $submission->currentWorkflowStep?->role_key === 'kepala_lpka') && Gate::allows('actOnCurrentStep', $submission);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approved', 'revision_requested', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:10000', 'required_if:decision,revision_requested', 'required_if:decision,rejected'],
            'revision_requirements' => ['required_if:decision,revision_requested', 'array', 'min:1', 'max:50', 'prohibited_unless:decision,revision_requested'],
            'revision_requirements.*' => ['required', 'integer', 'distinct', 'exists:service_requirements,id'],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->input('decision') !== 'revision_requested') {
                return;
            }
            $submission = $this->route('submission');
            if (! $submission instanceof Submission) {
                return;
            }
            $ids = array_map('intval', $this->input('revision_requirements', []));
            if ($submission->serviceType->requirements()->whereIn('id', $ids)->count() !== count(array_unique($ids))) {
                $validator->errors()->add('revision_requirements', 'Pilih dokumen yang termasuk dalam layanan pengajuan ini.');
            }
        }];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'decision.in' => 'Keputusan tidak didukung.', 'notes.required_if' => 'Tuliskan alasan untuk revisi atau penolakan.',
            'revision_requirements.required_if' => 'Pilih dokumen yang harus diperbaiki.', 'revision_requirements.*.exists' => 'Persyaratan dokumen tidak ditemukan.'];
    }
}

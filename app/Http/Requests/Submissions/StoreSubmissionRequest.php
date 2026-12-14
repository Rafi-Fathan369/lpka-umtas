<?php

namespace App\Http\Requests\Submissions;

use App\Models\ServiceType;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submissions\RequirementUploadValidator;
use App\Services\Submissions\SubmissionLetterTypes;
use App\Services\Submissions\SubmissionProfileRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->routeIs('guest-submissions.store') ? $this->user() === null : Gate::allows('create', Submission::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $guest = $this->routeIs('guest-submissions.store');
        $rules = [
            'letter_type' => ['nullable', 'string', 'max:30'],
            'requires_letter_type' => ['prohibited'],
            'service_type_id' => ['required', 'integer', Rule::exists('service_types', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'intent' => $guest ? ['prohibited'] : ['required', Rule::in(['draft', 'submit'])],
            'files' => ['sometimes', 'array'], 'files.*' => ['file'],
            'user_id' => ['prohibited'], 'division_id' => ['prohibited'], 'status' => ['prohibited'],
            'tracking_code' => ['prohibited'], 'current_workflow_step_id' => ['prohibited'],
            'submission_method' => ['prohibited'], 'external_url' => ['prohibited'], 'form_profile' => ['prohibited'],
            'activity_date' => ['nullable', 'date_format:Y-m-d'], 'ormawa_id' => ['nullable', 'integer'],
            'submitter_type' => ['nullable', 'string', 'max:30'], 'submitter_label' => ['nullable', 'string', 'max:255'],
        ];
        foreach (['name', 'nim', 'study_program', 'faculty', 'email', 'phone'] as $field) {
            $rules['guest_'.$field] = $guest ? ['required', 'string', 'max:255'] : ['prohibited'];
        }
        if ($guest) {
            $rules['guest_email'][] = 'email';
            $rules['guest_phone'][] = 'max:30';
            $rules['guest_nim'][] = 'max:50';
        }

        return $rules;
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $service = ServiceType::findOrFail($this->integer('service_type_id'));
            if (! $service->isAvailable() || ! $service->acceptsInternalSubmissions() || ($this->routeIs('guest-submissions.store') && ! $service->allow_guest)) {
                $validator->errors()->add('service_type_id', 'Layanan tidak tersedia untuk pengajuan ini.');

                return;
            }
            try {
                app(SubmissionLetterTypes::class)->metadata($service->collect_letter_type, $this->only('letter_type'), $this->routeIs('guest-submissions.store') || $this->input('intent') === 'submit');
                app(SubmissionProfileRules::class)->metadata($service->form_profile, $this->validatedMetadata(), $this->user() instanceof User ? $this->user() : null, $this->input('intent') === 'submit');
                app(RequirementUploadValidator::class)->validate($service, $this->uploads(), $this->routeIs('guest-submissions.store') || $this->input('intent') === 'submit');
            } catch (ValidationException $e) {
                foreach ($e->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
            }
        }];
    }

    /** @return array<int|string, UploadedFile> */
    public function uploads(): array
    {
        $files = $this->file('files', []);

        return is_array($files) ? $files : [];
    }

    /** @return array<string, mixed> */
    private function validatedMetadata(): array
    {
        return $this->only(['activity_date', 'ormawa_id', 'submitter_type', 'submitter_label']);
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'prohibited' => ':attribute tidak dapat ditentukan melalui formulir ini.', 'email' => 'Alamat email tidak valid.', 'max' => ':attribute maksimal :max karakter.', 'files.*.file' => 'Dokumen harus berupa berkas yang valid.', 'files.*.uploaded' => 'Dokumen gagal diunggah ke server. Pilih ulang berkas dan coba lagi. Jika tetap gagal, hubungi Admin LPKA.'];
    }
}

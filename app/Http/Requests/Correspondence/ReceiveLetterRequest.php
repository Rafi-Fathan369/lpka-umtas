<?php

namespace App\Http\Requests\Correspondence;

use App\Services\Correspondence\CorrespondenceIntake;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReceiveLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_keys($this->allFiles()) !== ['file']) {
                $validator->errors()->add('file', 'Unggah tepat satu PDF pada kolom surat.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = app(CorrespondenceIntake::class)->rules() + ['file' => ['bail', 'required', 'file', 'max:20480', 'extensions:pdf', 'mimetypes:application/pdf']];
        foreach (['files', 'attachments', 'category', 'status', 'division_id', 'user_id', 'service_type_id', 'tracking_code', 'tracking_secret_hash', 'file_path', 'is_confidential', 'form_profile', 'recipient_id', 'source_submission_id'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'required_without' => 'Email atau nomor HP wajib diisi.', 'email' => 'Email tidak valid.', 'phone.regex' => 'Nomor HP tidak valid.', 'exists' => 'ORMAWA tidak tersedia atau tidak aktif.', 'prohibited' => 'Data ini ditentukan server.', 'prohibited_unless' => 'Pilihan ORMAWA hanya untuk asal ORMAWA.', 'file.max' => 'PDF maksimal 20 MB.', 'file.mimetypes' => 'Unggah satu dokumen PDF.', 'file.extensions' => 'Unggah satu dokumen PDF.'];
    }
}

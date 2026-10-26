<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UploadSubmissionFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && (Gate::allows('update', $submission) || Gate::allows('uploadRevision', $submission));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['service_requirement_id' => ['required', 'integer'], 'file' => ['required', 'file']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'file.file' => 'Dokumen harus berupa berkas yang valid.', 'file.uploaded' => 'Dokumen gagal diunggah ke server. Pilih ulang berkas dan coba lagi. Jika tetap gagal, hubungi Admin LPKA.'];
    }
}

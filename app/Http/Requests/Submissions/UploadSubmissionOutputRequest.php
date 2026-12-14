<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use App\Models\SubmissionOutputFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UploadSubmissionOutputRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');

        return $submission instanceof Submission && Gate::allows('create', [SubmissionOutputFile::class, $submission]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'extensions:pdf', 'mimes:pdf', 'max:20480'], 'document_number' => ['required', 'string', 'max:255'], 'document_date' => ['required', 'date_format:Y-m-d'], 'is_released' => ['required', 'boolean'],
            'file_path' => ['prohibited'], 'submission_id' => ['prohibited'], 'uploaded_by' => ['prohibited'], 'version' => ['prohibited'], 'is_current' => ['prohibited'], 'output_code' => ['prohibited']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'file.extensions' => 'Dokumen terbit wajib berupa PDF.', 'file.mimes' => 'Isi dokumen harus berupa PDF.', 'file.max' => 'Dokumen maksimal 20 MB.', 'date_format' => 'Tanggal dokumen tidak valid.', 'prohibited' => ':attribute ditentukan oleh sistem.'];
    }
}

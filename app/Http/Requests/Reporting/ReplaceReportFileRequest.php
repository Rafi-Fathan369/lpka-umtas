<?php

namespace App\Http\Requests\Reporting;

use App\Models\ReportArchive;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReplaceReportFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $archive = $this->route('archive');

        return $archive instanceof ReportArchive && Gate::allows('update', $archive);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:20480'], 'file_path' => ['prohibited'], 'uploaded_by' => ['prohibited'], 'version' => ['prohibited']];
    }
}

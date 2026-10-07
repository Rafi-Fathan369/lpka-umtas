<?php

namespace App\Http\Requests\Reporting;

use App\Models\ReportArchive;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveReportArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $archive = $this->route('archive');

        return $archive instanceof ReportArchive ? Gate::allows('update', $archive) : Gate::allows('create', ReportArchive::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['report_type_id' => ['required', 'integer', 'exists:report_types,id'], 'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:10000'], 'year' => ['required', 'integer', 'between:1900,2200'],
            'period' => ['nullable', 'string', 'max:100'], 'reporting_period_type' => ['required', Rule::in(array_keys(ReportArchive::PERIODS))],
            'period_start' => ['nullable', 'date_format:Y-m-d', 'required_with:period_end'], 'period_end' => ['nullable', 'date_format:Y-m-d', 'required_with:period_start', 'after_or_equal:period_start'],
            'document_number' => ['nullable', 'string', 'max:255'], 'document_date' => ['nullable', 'date_format:Y-m-d'], 'is_active' => ['required', 'boolean'],
            'file' => [$this->route('archive') instanceof ReportArchive ? 'nullable' : 'required', 'file', 'max:20480'],
            'uploaded_by' => ['prohibited'], 'file_path' => ['prohibited'], 'version' => ['prohibited'], 'id' => ['prohibited']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'exists' => 'Pilihan tidak tersedia.', 'after_or_equal' => 'Akhir periode tidak boleh sebelum awal periode.', 'prohibited' => 'Data ini ditentukan server.', 'file.max' => 'Berkas maksimal 20 MB.'];
    }
}

<?php

namespace App\Http\Requests\AdministrativeArchive;

use App\Enums\AdministrativeDocumentKind;
use App\Models\AdministrativeDocumentEntry;
use App\Models\InternalTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ArchiveIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', AdministrativeDocumentEntry::class) || Gate::allows('viewAny', InternalTask::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['year' => ['nullable', 'integer', 'min:1900', 'max:9999'], 'kind' => ['nullable', Rule::enum(AdministrativeDocumentKind::class)], 'ormawa_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:100'], 'submitter' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['COMPLETED'])], 'is_active' => ['nullable', 'boolean']];
    }
}

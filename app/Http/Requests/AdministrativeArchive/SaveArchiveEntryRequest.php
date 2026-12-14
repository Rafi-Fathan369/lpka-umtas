<?php

namespace App\Http\Requests\AdministrativeArchive;

use App\Models\AdministrativeDocumentEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveArchiveEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entry = $this->route('entry');

        return $entry instanceof AdministrativeDocumentEntry && Gate::allows('update', $entry);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean'], 'submission_id' => ['prohibited'], 'submission_file_id' => ['prohibited'], 'submission_output_file_id' => ['prohibited'], 'kind' => ['prohibited']];
    }
}

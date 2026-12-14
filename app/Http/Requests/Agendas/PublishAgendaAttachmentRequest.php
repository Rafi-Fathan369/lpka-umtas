<?php

namespace App\Http\Requests\Agendas;

use App\Models\Agenda;
use Illuminate\Support\Facades\Gate;

class PublishAgendaAttachmentRequest extends StoreAgendaAttachmentRequest
{
    public function authorize(): bool
    {
        return $this->route('agenda') instanceof Agenda && Gate::allows('publish', $this->route('agenda'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['current_file_id' => ['required', 'integer', 'min:1'], 'attachment_is_public' => ['required', 'boolean'], 'file_path' => ['prohibited'], 'uploaded_by' => ['prohibited'], 'version' => ['prohibited'], 'file' => ['prohibited']];
    }
}

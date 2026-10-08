<?php

namespace App\Http\Requests\Agendas;

class PublishAgendaAttachmentRequest extends StoreAgendaAttachmentRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['current_file_id' => ['required', 'integer', 'min:1'], 'attachment_is_public' => ['required', 'boolean'], 'file_path' => ['prohibited'], 'uploaded_by' => ['prohibited'], 'version' => ['prohibited'], 'file' => ['prohibited']];
    }
}

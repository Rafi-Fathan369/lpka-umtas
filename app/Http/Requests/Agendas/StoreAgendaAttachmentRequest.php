<?php

namespace App\Http\Requests\Agendas;

use App\Models\Agenda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreAgendaAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $agenda = $this->route('agenda');

        return $agenda instanceof Agenda && Gate::allows('update', $agenda);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:20480'], 'file_path' => ['prohibited'], 'uploaded_by' => ['prohibited'], 'version' => ['prohibited'], 'attachment_is_public' => ['prohibited']];
    }
}

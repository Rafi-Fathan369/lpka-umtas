<?php

namespace App\Http\Requests\Agendas;

use App\Models\Agenda;
use App\Services\Agendas\AgendaInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class SaveAgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $agenda = $this->route('agenda');

        return $agenda instanceof Agenda ? Gate::allows('update', $agenda) : Gate::allows('create', Agenda::class);
    }

    protected function prepareForValidation(): void
    {
        $agenda = $this->route('agenda');
        $this->mergeIfMissing(['visibility' => $agenda instanceof Agenda ? $agenda->visibility->value : 'INTERNAL', 'is_active' => $agenda instanceof Agenda ? $agenda->is_active : false]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $agenda = $this->route('agenda');

        return app(AgendaInput::class)->rules($agenda instanceof Agenda ? $agenda : null) + ['file' => ['nullable', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:20480'], 'attachment_is_public' => ['prohibited'], 'created_by' => ['prohibited'], 'updated_by' => ['prohibited'], 'uploaded_by' => ['prohibited'], 'file_path' => ['prohibited'], 'version' => ['prohibited'], 'start_at' => ['prohibited'], 'end_at' => ['prohibited'], 'source_submission_id' => ['prohibited'], 'id' => ['prohibited']];
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            try {
                $agenda = $this->route('agenda');
                app(AgendaInput::class)->attributes($this->all(), $agenda instanceof Agenda ? $agenda : null);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($field, $message);
                    }
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'required_with' => 'Tanggal dan jam selesai harus diisi berpasangan.', 'date_format' => 'Format tanggal atau jam tidak valid.', 'exists' => 'Bagian tidak tersedia.', 'prohibited' => 'Data ini ditentukan server.', 'file.max' => 'Lampiran PDF maksimal 20 MB.'];
    }
}

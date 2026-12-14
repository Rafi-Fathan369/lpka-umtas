<?php

namespace App\Http\Requests\Correspondence;

use App\Http\Requests\Agendas\SaveAgendaRequest;
use App\Models\LetterDetail;
use Illuminate\Support\Facades\Gate;

class LetterAgendaRequest extends SaveAgendaRequest
{
    public function authorize(): bool
    {
        return $this->route('letter') instanceof LetterDetail && Gate::allows('convert', $this->route('letter'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_replace(parent::rules(), ['file' => ['prohibited']]);
    }
}

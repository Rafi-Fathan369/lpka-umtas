<?php

namespace App\Http\Requests\Agendas;

use App\Enums\AgendaVisibility;
use App\Models\Agenda;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AgendaIndexRequest extends PublicAgendaIndexRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', Agenda::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();
        $division = Rule::exists('divisions', 'id');
        if ($user?->hasRole('kepala_bagian')) {
            $division->where('id', $user->division_id ?? 0);
        }

        return array_replace(parent::rules(), ['visibility' => ['nullable', Rule::enum(AgendaVisibility::class)], 'is_active' => ['nullable', 'boolean'], 'division_id' => ['nullable', 'integer', $division]]);
    }
}

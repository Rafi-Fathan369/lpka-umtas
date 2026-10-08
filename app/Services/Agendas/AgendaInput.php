<?php

namespace App\Services\Agendas;

use App\Enums\AgendaCategory;
use App\Enums\AgendaVisibility;
use App\Models\Agenda;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgendaInput
{
    /** @return array<string, mixed> */
    public function rules(?Agenda $agenda = null): array
    {
        return ['title' => ['required', 'string', 'max:255'], 'category' => ['required', Rule::enum(AgendaCategory::class)],
            'description' => ['nullable', 'string', 'max:50000'], 'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before:2101-01-01'], 'start_time' => ['required', 'date_format:H:i'],
            'end_date' => ['nullable', 'required_with:end_time', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before:2101-01-01'],
            'end_time' => ['nullable', 'required_with:end_date', 'date_format:H:i'], 'visibility' => ['required', Rule::enum(AgendaVisibility::class)], 'is_active' => ['required', 'boolean'],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $agenda ? ($agenda->division_id ?? 0) : 0))]];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function attributes(array $data, ?Agenda $agenda = null): array
    {
        $validated = Validator::make($data + ['visibility' => $agenda ? $agenda->visibility->value : 'INTERNAL', 'is_active' => $agenda ? $agenda->is_active : false], $this->rules($agenda), ['required' => ':attribute wajib diisi.', 'required_with' => 'Tanggal dan jam selesai harus diisi berpasangan.', 'date_format' => ':attribute tidak valid.'])->validate();
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $validated['start_date'].' '.$validated['start_time'], 'Asia/Jakarta');
        $end = ! empty($validated['end_date']) ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $validated['end_date'].' '.$validated['end_time'], 'Asia/Jakarta') : null;
        if ($start === null || (! empty($validated['end_date']) && $end === null)) {
            throw ValidationException::withMessages(['start_date' => 'Tanggal atau jam tidak valid.']);
        }
        if ($end && $end->lessThan($start)) {
            throw ValidationException::withMessages(['end_date' => 'Waktu selesai tidak boleh mendahului waktu mulai.']);
        }

        return array_intersect_key($validated, array_flip(['title', 'category', 'description', 'location', 'visibility', 'is_active', 'division_id']))
            + ['start_at' => $start->utc()->format('Y-m-d H:i:s'), 'end_at' => $end?->utc()->format('Y-m-d H:i:s')];
    }
}

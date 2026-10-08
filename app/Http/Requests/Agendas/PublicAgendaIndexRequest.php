<?php

namespace App\Http\Requests\Agendas;

use App\Enums\AgendaCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PublicAgendaIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['month' => ['nullable', 'integer', 'between:1,12'], 'year' => ['nullable', 'integer', 'between:1900,2100'], 'category' => ['nullable', Rule::enum(AgendaCategory::class)], 'date' => ['nullable', 'date_format:Y-m-d'], 'page' => ['nullable', 'integer', 'min:1', 'max:100000'], 'visibility' => ['prohibited'], 'division_id' => ['prohibited'], 'is_active' => ['prohibited']];
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('date')) {
                return;
            }
            $now = now('Asia/Jakarta');
            $month = (int) ($this->input('month') ?: $now->month);
            $year = (int) ($this->input('year') ?: $now->year);
            if (substr((string) $this->input('date'), 0, 7) !== sprintf('%04d-%02d', $year, $month)) {
                $validator->errors()->add('date', 'Tanggal harus berada pada bulan yang dipilih.');
            }
        }];
    }
}

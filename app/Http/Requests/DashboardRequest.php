<?php

namespace App\Http\Requests;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewDashboard', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'period' => ['nullable', Rule::in(['month', '3', '6', '12', 'custom'])],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'date_from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'date_to' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('achievement_academic_years', 'id')],
            'achievement_status' => ['nullable', Rule::in(['PENDING', 'VERIFIED'])],
            'status' => ['nullable', Rule::in(['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED', 'APPROVED', 'REJECTED', 'COMPLETED'])],
            'service_type_id' => ['nullable', 'integer', 'min:1'],
            'submissions_page' => ['nullable', 'integer', 'min:1'],
            'queue_page' => ['nullable', 'integer', 'min:1'],
            'activity_page' => ['nullable', 'integer', 'min:1'],
            'notifications_page' => ['nullable', 'integer', 'min:1'],
            'divisions_page' => ['nullable', 'integer', 'min:1'],
            'services_page' => ['nullable', 'integer', 'min:1'],
        ];
        if ($this->user()?->hasRole('mahasiswa')) {
            // Student dashboard retains its own active-year/ownership rules and ignores analytics inputs.
            foreach (['period', 'month', 'year', 'date_from', 'date_to', 'division_id', 'academic_year_id', 'achievement_status'] as $key) {
                unset($rules[$key]);
            }
        }

        return $rules;
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->user()?->hasRole('mahasiswa')) {
                return;
            }
            if ($this->input('period') === 'custom' && CarbonImmutable::parse($this->string('date_from')->toString())->diffInDays(CarbonImmutable::parse($this->string('date_to')->toString())) > 730) {
                $validator->errors()->add('date_to', 'Pilih rentang maksimal dua tahun.');
            }
            $user = $this->user();
            if ($user?->hasRole('kepala_bagian') && ! $user->hasRole('mahasiswa') && $this->filled('division_id') && (int) $this->input('division_id') !== $user->division_id) {
                $validator->errors()->add('division_id', 'Pilih bagian yang menjadi kewenangan Anda.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['status.in' => 'Status pengajuan tidak dikenal.', 'integer' => ':attribute harus berupa bilangan bulat.', 'min' => ':attribute minimal :min.'];
    }
}

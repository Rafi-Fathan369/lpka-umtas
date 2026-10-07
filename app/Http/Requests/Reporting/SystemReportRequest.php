<?php

namespace App\Http\Requests\Reporting;

use App\Models\User;
use App\Services\Reporting\ReportAccess;
use App\Services\Reporting\ReportStatisticsQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SystemReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewSystemReports');
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('date_from') && ! $this->filled('date_to')) {
            $this->merge(['date_from' => now()->startOfYear()->toDateString(), 'date_to' => now()->endOfYear()->toDateString()]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();
        $divisionRules = ['nullable', 'integer', 'exists:divisions,id'];
        $services = [];
        if ($user instanceof User) {
            if (app(ReportAccess::class)->divisionScoped($user)) {
                $divisionRules[] = Rule::in([$user->division_id]);
            }
            $services = app(ReportStatisticsQuery::class)->filterServices($user)->pluck('id')->all();
        }

        return ['date_from' => ['required', 'date_format:Y-m-d'], 'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'division_id' => $divisionRules, 'service_type_id' => ['nullable', 'integer', Rule::in($services)],
            'status' => ['nullable', Rule::in(['SUBMITTED', 'IN_REVIEW', 'REVISION_REQUIRED', 'REVISED', 'APPROVED', 'REJECTED', 'COMPLETED'])]];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->has('date_from') && ! $validator->errors()->has('date_to') && Carbon::parse($this->string('date_to')->toString())->gt(Carbon::parse($this->string('date_from')->toString())->addYears(10))) {
                $validator->errors()->add('date_to', 'Rentang laporan maksimal sepuluh tahun.');
            }
        }];
    }
}

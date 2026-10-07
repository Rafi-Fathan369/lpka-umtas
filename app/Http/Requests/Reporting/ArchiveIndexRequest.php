<?php

namespace App\Http\Requests\Reporting;

use App\Models\ReportArchive;
use App\Models\User;
use App\Services\Reporting\ReportAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ArchiveIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', ReportArchive::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();
        $divisionRules = ['nullable', 'integer', 'exists:divisions,id'];
        if ($user instanceof User && app(ReportAccess::class)->divisionScoped($user)) {
            $divisionRules[] = Rule::in([$user->division_id]);
        }

        return ['q' => ['nullable', 'string', 'max:200'], 'division_id' => $divisionRules, 'report_type_id' => ['nullable', 'integer', 'exists:report_types,id'],
            'year' => ['nullable', 'integer', 'between:1900,2200'], 'reporting_period_type' => ['nullable', Rule::in(array_keys(ReportArchive::PERIODS))], 'is_active' => ['nullable', 'boolean']];
    }
}

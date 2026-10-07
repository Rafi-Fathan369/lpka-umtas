<?php

namespace App\Http\Requests\Ai;

use App\Http\Requests\Reporting\SystemReportRequest;
use App\Services\Ai\AiLimits;
use Illuminate\Support\Facades\Gate;

class AiReportRequest extends SystemReportRequest
{
    use RejectsAiValidation;

    public function authorize(): bool
    {
        return parent::authorize() && Gate::allows('useAi');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(parent::rules(), ['question' => ['required', 'string', 'max:'.AiLimits::get('prompt_chars', 1000, 2000)], 'sql' => ['prohibited'], 'tools' => ['prohibited']]);
    }
}

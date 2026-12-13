<?php

namespace App\Http\Requests\Ai;

use App\Services\Ai\AiLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AiPromptRequest extends FormRequest
{
    use RejectsAiValidation;

    public function authorize(): bool
    {
        return $this->user() === null || Gate::allows('useAi');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['question' => ['required', 'string', 'max:'.AiLimits::get('prompt_chars', 1000, 2000)], 'feature' => ['required', Rule::in(['chat', 'faq', 'recommendation'])],
            'tools' => ['prohibited'], 'sql' => ['prohibited'], 'system' => ['prohibited'], 'api_key' => ['prohibited'], 'sources' => ['prohibited'],
            ...self::historyRules($this->input('feature') === 'chat')];
    }

    /** @return array<string, mixed> */
    public static function historyRules(bool $chat): array
    {
        return ['history' => ['sometimes', Rule::prohibitedIf(! $chat), 'array', 'list', 'max:6'],
            'history.*' => ['required', 'array:role,content'], 'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:1000']];
    }
}

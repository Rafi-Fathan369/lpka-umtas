<?php

namespace App\Http\Requests\Correspondence;

use App\Enums\LetterCategory;
use App\Enums\SubmissionLetterType;
use App\Models\LetterDetail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LetterIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', LetterDetail::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(['requests', 'incoming'])],
            'scope' => ['nullable', Rule::in(['all', 'queue'])],
            'letter_type' => ['nullable', Rule::enum(SubmissionLetterType::class)],
            'q' => ['nullable', 'string', 'max:255'], 'category' => ['nullable', Rule::enum(LetterCategory::class)],
            'status' => ['nullable', Rule::in($this->input('tab') === 'incoming'
                ? ['SUBMITTED', 'IN_REVIEW', 'COMPLETED', 'REJECTED', 'REVISION_REQUIRED']
                : ['SUBMITTED', 'IN_REVIEW', 'REVISED', 'APPROVED', 'COMPLETED', 'REJECTED', 'REVISION_REQUIRED'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

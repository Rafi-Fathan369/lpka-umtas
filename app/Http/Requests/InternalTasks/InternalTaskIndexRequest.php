<?php

namespace App\Http\Requests\InternalTasks;

use App\Enums\InternalTaskStatus;
use App\Models\InternalTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InternalTaskIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', InternalTask::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['nullable', Rule::enum(InternalTaskStatus::class)], 'title' => ['nullable', 'string', 'max:100']];
    }
}

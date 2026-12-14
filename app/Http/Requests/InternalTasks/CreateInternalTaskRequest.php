<?php

namespace App\Http\Requests\InternalTasks;

use App\Models\InternalTask;
use App\Services\InternalTasks\InternalTaskInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CreateInternalTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', InternalTask::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(InternalTaskInput::class)->creationRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'prohibited' => 'Data ini ditentukan server.', 'file.max' => 'PDF maksimal 20 MB.'];
    }
}

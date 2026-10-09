<?php

namespace App\Http\Requests\InternalTasks;

use App\Actions\InternalTasks\TransitionInternalTaskAction;
use App\Models\InternalTask;
use App\Services\InternalTasks\InternalTaskInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class TransitionInternalTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $operation = $this->route('operation');

        return is_string($operation) && in_array($operation, TransitionInternalTaskAction::OPERATIONS, true) && $this->route('task') instanceof InternalTask && Gate::allows($operation, $this->route('task'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(InternalTaskInput::class)->transitionRules((string) $this->route('operation'));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'prohibited' => 'Data ini ditentukan server.', 'file.max' => 'PDF maksimal 20 MB.', 'delivered_at.date_format' => 'Gunakan tanggal dan jam WIB dengan detik.'];
    }
}

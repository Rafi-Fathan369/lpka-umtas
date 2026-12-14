<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:150'], 'role' => ['nullable', Rule::in(AdminAccountGuard::ROLES)],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'], 'status' => ['nullable', Rule::in(['active', 'inactive', 'deleted'])],
            'verified' => ['nullable', Rule::in(['yes', 'no'])], 'page' => ['nullable', 'integer', 'between:1,100000']];
    }
}

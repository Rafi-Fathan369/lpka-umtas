<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', User::class) && ($this->user()?->can('manage-settings') ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['permissions' => ['sometimes', 'array', 'max:100'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
            'confirm_change' => ['required', 'accepted']];
    }
}

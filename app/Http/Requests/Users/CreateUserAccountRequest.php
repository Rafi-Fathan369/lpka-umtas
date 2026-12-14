<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateUserAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(12)], 'role' => ['required', Rule::in(AdminAccountGuard::ROLES)],
            'division_id' => [Rule::requiredIf($this->input('role') === 'kepala_bagian'), 'nullable', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
            'nim' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nim')], 'phone' => ['nullable', 'string', 'max:50'], 'is_active' => ['required', 'boolean'],
            'confirm_change' => ['required', 'accepted'], 'email_verified_at' => ['prohibited'], 'permissions' => ['prohibited']];
    }
}

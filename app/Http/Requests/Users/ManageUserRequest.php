<?php

namespace App\Http\Requests\Users;

use App\Actions\Users\SaveUserAccountAction;
use App\Models\User;
use App\Services\Users\AdminAccountGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ManageUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $subject = $this->route('user');

        return $subject instanceof User && Gate::allows('update', $subject);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $subject = $this->route('user');
        abort_unless($subject instanceof User, 404);
        $rules = match ($this->route()?->getName()) {
            'users.role' => ['role' => ['required', Rule::in(AdminAccountGuard::ROLES)], 'division_id' => [Rule::requiredIf($this->input('role') === 'kepala_bagian'), 'nullable', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)]],
            'users.reset-password' => [],
            default => app(SaveUserAccountAction::class)->rules($subject),
        };
        $rules['confirm_change'] = ['required', 'accepted'];
        foreach (['password', 'password_confirmation', 'email_verified_at', 'remember_token', 'permissions', 'two_factor_secret', 'two_factor_recovery_codes'] as $field) {
            $rules[$field] = ['prohibited'];
        }
        if (! $this->routeIs('users.role')) {
            $rules['role'] = $rules['division_id'] = ['prohibited'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['confirm_change.accepted' => 'Konfirmasikan perubahan akses atau data akun.', 'confirm_change.required' => 'Konfirmasi perubahan wajib dipilih.', 'division_id.required' => 'Kepala Bagian wajib memiliki bagian aktif.', 'division_id.exists' => 'Pilih bagian resmi yang masih aktif.', 'role.in' => 'Pilih salah satu dari empat role resmi.', 'email.unique' => 'Email sudah digunakan akun lain.', 'prohibited' => 'Kolom ini tidak dapat diubah melalui pengelolaan akun.'];
    }
}

<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DeleteUserAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $subject = $this->route('user');

        return $subject instanceof User && Gate::allows('delete', $subject);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $subject = $this->route('user');
        abort_unless($subject instanceof User, 404);

        return ['confirm_name' => ['required', 'string', Rule::in([$subject->name])], 'confirm_change' => ['required', 'accepted']];
    }

    public function messages(): array
    {
        return ['confirm_name.in' => 'Ketik nama akun persis seperti yang ditampilkan.', 'confirm_name.required' => 'Nama akun wajib diketik sebagai konfirmasi.', 'confirm_change.accepted' => 'Konfirmasikan dampak penghapusan akun.'];
    }
}

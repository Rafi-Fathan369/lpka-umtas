<?php

namespace App\Http\Requests\Submissions;

use Illuminate\Foundation\Http\FormRequest;

class TrackGuestSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['tracking_code' => ['required', 'string', 'max:48', 'regex:/^LPKA-[0-9]{4}-[A-F0-9]{24}$/'],
            'email' => ['nullable', 'required_without:nim', 'email', 'max:255'], 'nim' => ['nullable', 'required_without:email', 'string', 'max:50']];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'required_without' => 'Masukkan email atau NIM untuk verifikasi.', 'tracking_code.regex' => 'Format kode pelacakan tidak valid.'];
    }
}

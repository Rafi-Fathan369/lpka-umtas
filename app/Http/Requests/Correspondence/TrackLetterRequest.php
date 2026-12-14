<?php

namespace App\Http\Requests\Correspondence;

use Illuminate\Foundation\Http\FormRequest;

class TrackLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['tracking_code' => ['required', 'string', 'regex:/^SURAT-LPKA-[0-9]{4}-[A-F0-9]{24}$/D'], 'receipt_secret' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => 'Kode atau kunci tanda terima tidak valid.', 'string' => 'Kode atau kunci tanda terima tidak valid.', 'regex' => 'Kode atau kunci tanda terima tidak valid.'];
    }
}

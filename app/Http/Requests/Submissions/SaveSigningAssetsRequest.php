<?php

namespace App\Http\Requests\Submissions;

use App\Models\User;
use App\Services\Submissions\SigningAssets;
use Illuminate\Foundation\Http\FormRequest;

class SaveSigningAssetsRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        return route('signing-settings.index');
    }

    public function authorize(): bool
    {
        return $this->user() instanceof User && app(SigningAssets::class)->canManage($this->user());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $image = ['nullable', 'file', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:4096', 'dimensions:max_width=3000,max_height=3000'];

        return ['signature' => $image, 'stamp' => $image, 'remove_stamp' => ['nullable', 'boolean']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['mimes' => 'Gunakan gambar PNG atau JPG.', 'mimetypes' => 'Gunakan gambar PNG atau JPG.', 'max' => 'Gambar maksimal 4 MB.', 'dimensions' => 'Ukuran gambar maksimal 3000 × 3000 piksel.', 'uploaded' => 'Gambar gagal diunggah. Pilih ulang berkas.'];
    }
}

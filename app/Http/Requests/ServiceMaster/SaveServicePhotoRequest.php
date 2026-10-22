<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveServicePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('serviceType') instanceof ServiceType && Gate::allows('update', $this->route('serviceType'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $service = $this->route('serviceType');

        return [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'photo_alt' => [Rule::requiredIf(! $this->boolean('remove_photo') && ($this->hasFile('photo') || ($service instanceof ServiceType && $service->getAttribute('photo_path')))), 'nullable', 'string', 'max:255'],
            'photo_x' => ['required', 'integer', 'between:0,100'],
            'photo_y' => ['required', 'integer', 'between:0,100'],
            'photo_shade' => ['required', 'integer', 'between:0,70'],
            'remove_photo' => ['sometimes', 'boolean'],
            'photo_path' => ['prohibited'], 'service_type_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['photo.max' => 'Foto layanan maksimal 5 MB.', 'photo.image' => 'Gunakan gambar JPG, PNG, atau WebP.', 'photo.dimensions' => 'Resolusi foto maksimal 6000 × 6000 piksel.', 'photo_alt.required' => 'Isi deskripsi singkat foto untuk aksesibilitas.', 'photo_x.between' => 'Posisi foto harus 0–100%.', 'photo_y.between' => 'Posisi foto harus 0–100%.', 'photo_shade.between' => 'Shade harus 0–70%.'];
    }
}

<?php

namespace App\Http\Requests\PublicWebsite;

use App\Models\Division;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceCatalogueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'bagian' => ['nullable', 'string', Rule::in(['lpka', ...Division::active()->pluck('code')->all()])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

<?php

namespace App\Http\Requests\ServiceMaster;

use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SetupRevisionV2ServicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', ServiceType::class) && ! $this->user()?->hasAnyRole(['mahasiswa', 'kepala_bagian']);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['sk_requirement' => ['nullable', 'required_with:sk_division', 'string', 'max:255'], 'correspondence_institution' => ['sometimes', 'boolean']];
        foreach (['lpj', 'sk', 'correspondence'] as $key) {
            $rules[$key.'_division'] = ['nullable', 'string', Rule::exists('divisions', 'code')->where('is_active', true)];
        }
        foreach (['lpj', 'sk'] as $key) {
            $rules[$key.'_workflow'] = ['nullable', 'required_with:'.$key.'_division', Rule::in(['division', 'head'])];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required_with' => 'Lengkapi keputusan workflow dan dokumen untuk bagian yang dipilih.', 'exists' => 'Bagian aktif tidak tersedia.'];
    }
}

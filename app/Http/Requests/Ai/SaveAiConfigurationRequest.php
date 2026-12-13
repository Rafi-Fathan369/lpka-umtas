<?php

namespace App\Http\Requests\Ai;

use App\Services\Ai\AiRegistry;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveAiConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageAi');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $provider = $this->input('provider', app(AiRegistry::class)->driver());

        return [
            'is_enabled' => ['required', 'boolean'],
            'provider' => ['sometimes', 'required', Rule::in(['openai', 'relink'])],
            'model' => ['required', 'string', 'max:80', 'regex:'.($provider === 'relink' ? AiRegistry::GATEWAY_MODEL_PATTERN : AiRegistry::MODEL_PATTERN)],
            'api_key' => ['nullable', 'string', 'min:20', 'max:512', 'regex:/^[a-zA-Z0-9_\-]+$/D'],
            'prepare_sources' => ['sometimes', 'boolean'],
            'base_url' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'model.required' => 'Pilih model AI yang digunakan.',
            'model.regex' => 'Gunakan ID model yang valid untuk provider terpilih.',
            'api_key.min' => 'API key belum lengkap.',
            'api_key.max' => 'API key terlalu panjang.',
            'api_key.regex' => 'API key tidak boleh berisi spasi atau karakter khusus lain.',
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->boolean('is_enabled') && ! $this->filled('api_key') && app(AiRegistry::class)->apiKey() === '') {
                $validator->errors()->add('api_key', 'Masukkan API key sebelum mengaktifkan AI.');
            }
        }];
    }

    protected function failedValidation(Validator $validator): never
    {
        $response = $this->expectsJson()
            ? response()->json(['message' => 'Periksa pengaturan AI.', 'errors' => $validator->errors()], 422)
            : redirect()->route('ai.management')->withErrors($validator);

        throw new HttpResponseException($response);
    }
}

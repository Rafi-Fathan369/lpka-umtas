<?php

namespace App\Http\Requests\Correspondence;

use App\Enums\LetterCategory;
use App\Models\LetterDetail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $letter = $this->route('letter');
        $operation = $this->route('operation');

        return $letter instanceof LetterDetail && is_string($operation) && in_array($operation, ['verify', 'classify', 'dispose', 'process', 'handle', 'complete'], true) && Gate::allows($operation, $letter);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $operation = $this->route('operation');

        return ['category' => [$operation === 'classify' ? 'required' : 'prohibited', Rule::enum(LetterCategory::class)], 'recipient_id' => [$operation === 'dispose' ? 'required' : 'prohibited', 'integer', Rule::exists('users', 'id')], 'note' => [$operation === 'dispose' ? 'nullable' : 'prohibited', 'string', 'max:10000'], 'processing_note' => [$operation === 'handle' ? 'nullable' : 'prohibited', 'string', 'max:10000'], 'status' => ['prohibited'], 'division_id' => ['prohibited'], 'is_active' => ['prohibited'], 'submitted_at' => ['prohibited'], 'handled_at' => ['prohibited'], 'assigned_division_id' => ['prohibited']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'exists' => 'Penerima tidak tersedia.', 'prohibited' => 'Data ini ditentukan server.', 'max' => ':attribute melebihi batas :max.'];
    }
}

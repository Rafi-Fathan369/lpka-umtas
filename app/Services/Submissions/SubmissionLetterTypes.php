<?php

namespace App\Services\Submissions;

use App\Enums\SubmissionLetterType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubmissionLetterTypes
{
    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function metadata(bool $enabled, array $data, bool $complete): array
    {
        $validated = Validator::make(['letter_type' => $data['letter_type'] ?? null], [
            'letter_type' => $enabled ? [Rule::requiredIf($complete), 'nullable', Rule::enum(SubmissionLetterType::class)] : ['prohibited'],
        ], ['required' => 'Pilih jenis surat sebelum mengirim pengajuan.', 'enum' => 'Jenis surat tidak tersedia.', 'prohibited' => 'Jenis surat hanya tersedia pada layanan yang mengaktifkan pilihan ini.'])->validate();

        return $enabled ? $validated : [];
    }
}

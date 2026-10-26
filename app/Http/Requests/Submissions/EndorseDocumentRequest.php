<?php

namespace App\Http\Requests\Submissions;

use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Submissions\DocumentEndorsement;
use Illuminate\Foundation\Http\FormRequest;

class EndorseDocumentRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        return route('submissions.document-review', [$this->route('submission'), $this->route('file')]);
    }

    public function authorize(): bool
    {
        $actor = $this->user();
        $submission = $this->route('submission');
        $file = $this->route('file');

        return $actor instanceof User && $submission instanceof Submission && $file instanceof SubmissionFile
            && app(DocumentEndorsement::class)->approval($actor, $submission, $file) !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['request_key' => ['required', 'uuid'], 'expected_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'confirmed' => ['accepted'],
            'signature_asset_id' => ['required', 'integer', 'min:1'], 'stamp_asset_id' => ['nullable', 'integer', 'min:1'],
            'signature' => ['prohibited'], 'stamp' => ['prohibited']];
        foreach (['signature', 'stamp'] as $kind) {
            $rules[$kind.'_page'] = [$kind === 'signature' ? 'required' : 'required_with:stamp_asset_id', 'nullable', 'integer', 'between:1,300'];
            foreach (['x', 'y', 'w', 'h'] as $coordinate) {
                $rules[$kind.'_'.$coordinate] = [$kind === 'signature' ? 'required' : 'required_with:stamp_asset_id', 'nullable', 'numeric', in_array($coordinate, ['w', 'h'], true) ? 'between:0.01,1' : 'between:0,1'];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['confirmed.accepted' => 'Periksa pratinjau dan konfirmasikan pemasangan tanda tangan.', 'signature_asset_id.required' => 'Atur tanda tangan melalui Pengaturan Akun terlebih dahulu.', 'prohibited' => 'Kelola gambar melalui Pengaturan Akun.'];
    }
}

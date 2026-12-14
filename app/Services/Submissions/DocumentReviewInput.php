<?php

namespace App\Services\Submissions;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentReviewInput
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'request_key' => ['required', 'uuid'], 'expected_epoch' => ['required', 'integer', 'min:0'],
            'expected_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'operation' => ['required', Rule::in(['approved', 'revision_requested', 'rejected'])],
            'visibility' => ['required', Rule::in(['APPLICANT', 'INTERNAL'])],
            'applicant_message' => ['nullable', 'string', 'max:2000', 'required_if:operation,rejected'],
            'annotations' => ['present', 'array', 'max:300'],
            'annotations.*' => ['array:page,tool,x,y,w,h,points,comment'],
            'annotations.*.page' => ['required', 'integer', 'between:1,300'],
            'annotations.*.tool' => ['required', Rule::in(['highlight', 'red', 'pen', 'comment'])],
            'annotations.*.x' => ['required', 'numeric', 'between:0,1'], 'annotations.*.y' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.w' => ['required', 'numeric', 'between:0,1'], 'annotations.*.h' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.points' => ['sometimes', 'array', 'max:500'], 'annotations.*.points.*' => ['array:x,y'],
            'annotations.*.points.*.x' => ['required', 'numeric', 'between:0,1'], 'annotations.*.points.*.y' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validate(array $input): array
    {
        $data = Validator::make($input, $this->rules(), ['applicant_message.required_if' => 'Tuliskan alasan singkat penolakan.'])->validate();
        if ($data['operation'] !== 'approved' && $data['visibility'] !== 'APPLICANT') {
            throw ValidationException::withMessages(['visibility' => 'Koreksi revisi atau penolakan harus dapat dibaca pemohon.']);
        }
        if ($data['operation'] === 'revision_requested' && blank($data['applicant_message'] ?? null) && $data['annotations'] === []) {
            throw ValidationException::withMessages(['applicant_message' => 'Beri tanda pada PDF atau tuliskan koreksi singkat.']);
        }
        foreach ($data['annotations'] as $a) {
            if ($a['x'] + $a['w'] > 1.00001 || $a['y'] + $a['h'] > 1.00001
                || ($a['tool'] === 'pen' && count($a['points'] ?? []) < 2) || ($a['tool'] === 'comment' && blank($a['comment'] ?? null))) {
                throw ValidationException::withMessages(['annotations' => 'Posisi koreksi harus di dalam halaman dan komentar harus diisi.']);
            }
        }

        return $data;
    }
}

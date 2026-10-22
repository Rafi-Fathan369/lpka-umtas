<?php

namespace App\Services\Submissions;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewInput
{
    /** @return array<string, mixed> */
    public function rules(bool $draft = false): array
    {
        $rules = [
            'draft_revision' => [$draft ? 'required' : 'sometimes', 'integer', 'min:0'],
            'request_key' => ['required', 'uuid'], 'expected_epoch' => ['required', 'integer', 'min:0'],
            'expected_sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'operation' => ['required', Rule::in(['approved', 'revision_requested', 'note', 'meeting', 'hardcopy', 'rejected', 'return_admin'])],
            'visibility' => ['required', Rule::in(['APPLICANT', 'INTERNAL'])],
            'applicant_message' => ['nullable', 'string', 'max:10000', 'required_if:operation,revision_requested,rejected,meeting,hardcopy'],
            'admin_instruction' => ['nullable', 'string', 'max:10000', 'required_if:operation,return_admin'],
            'meeting_at' => ['nullable', 'date_format:Y-m-d\TH:i'], 'meeting_place' => ['nullable', 'string', 'max:255'],
            'hardcopy_document' => ['nullable', 'string', 'max:255', 'required_if:operation,hardcopy'],
            'hardcopy_copies' => ['nullable', 'integer', 'between:1,50'],
            'revision_requirements' => ['required_if:operation,revision_requested', 'array', 'max:50'],
            'revision_requirements.*' => ['integer', 'distinct'],
            'annotations' => ['present', 'array', 'max:300'],
            'annotations.*' => ['array:page,tool,x,y,w,h,points,comment'],
            'annotations.*.page' => ['required', 'integer', 'between:1,1000'],
            'annotations.*.tool' => ['required', Rule::in(['highlight', 'red', 'pen', 'comment'])],
            'annotations.*.x' => ['required', 'numeric', 'between:0,1'], 'annotations.*.y' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.w' => ['required', 'numeric', 'between:0,1'], 'annotations.*.h' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.points' => ['sometimes', 'array', 'max:500'],
            'annotations.*.points.*' => ['array:x,y'],
            'annotations.*.points.*.x' => ['required', 'numeric', 'between:0,1'], 'annotations.*.points.*.y' => ['required', 'numeric', 'between:0,1'],
            'annotations.*.comment' => ['nullable', 'string', 'max:2000'],
        ];
        if ($draft) {
            foreach (['applicant_message', 'admin_instruction', 'hardcopy_document', 'revision_requirements'] as $field) {
                $rules[$field] = array_values(array_filter($rules[$field], fn ($rule) => ! str_starts_with($rule, 'required_if:')));
                $rules[$field][] = 'sometimes';
            }
        }

        return $rules;
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function validate(array $input, bool $draft = false): array
    {
        $data = Validator::make($input, $this->rules($draft))->validate();
        if (! $draft && in_array($data['operation'], ['revision_requested', 'rejected', 'meeting', 'hardcopy'], true) && $data['visibility'] !== 'APPLICANT') {
            throw ValidationException::withMessages(['visibility' => 'Koreksi atau permintaan kepada mahasiswa harus dapat dibaca mahasiswa. Instruksi Admin tetap internal.']);
        }
        foreach ($data['annotations'] as $annotation) {
            if ((float) $annotation['x'] + (float) $annotation['w'] > 1.00001 || (float) $annotation['y'] + (float) $annotation['h'] > 1.00001
                || ($annotation['tool'] === 'pen' && count($annotation['points'] ?? []) < 2)
                || ($annotation['tool'] === 'comment' && blank($annotation['comment'] ?? null))) {
                throw ValidationException::withMessages(['annotations' => 'Posisi tanda harus di dalam halaman. Pena memerlukan garis; komentar memerlukan isi.']);
            }
        }
        if (! $draft && $data['operation'] === 'note' && blank($data['applicant_message'] ?? null) && blank($data['admin_instruction'] ?? null) && $data['annotations'] === []) {
            throw ValidationException::withMessages(['applicant_message' => 'Isi catatan, instruksi, atau anotasi.']);
        }

        return $data;
    }
}

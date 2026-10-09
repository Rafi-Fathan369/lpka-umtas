<?php

namespace App\Services\InternalTasks;

class InternalTaskInput
{
    /** @return array<string, mixed> */
    public function creationRules(): array
    {
        return ['title' => ['required', 'string', 'max:255'], 'instructions' => ['required', 'string', 'max:20000'], 'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'destination_office' => ['required', 'string', 'max:255'], 'deadline' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'file' => ['nullable', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:20480'], 'status' => ['prohibited'], 'issued_by' => ['prohibited'], 'approved_file_id' => ['prohibited'], 'file_path' => ['prohibited']];
    }

    /** @return array<string, mixed> */
    public function transitionRules(string $operation): array
    {
        return ['notes' => [$operation === 'revision' ? 'required' : 'nullable', 'string', 'max:10000'],
            'file' => [$operation === 'upload' ? 'required' : ($operation === 'deliver' ? 'nullable' : 'prohibited'), 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:20480'],
            'delivered_at' => [$operation === 'deliver' ? 'required' : 'prohibited', 'date_format:Y-m-d\TH:i:s'],
            'status' => ['prohibited'], 'issued_by' => ['prohibited'], 'assigned_to' => ['prohibited'], 'approved_file_id' => ['prohibited'], 'review_file_id' => ['prohibited'], 'version' => ['prohibited'], 'file_path' => ['prohibited']];
    }
}

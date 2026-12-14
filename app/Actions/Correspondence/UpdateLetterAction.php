<?php

namespace App\Actions\Correspondence;

use App\Actions\Submissions\CompleteSubmissionAction;
use App\Enums\LetterCategory;
use App\Models\LetterDetail;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class UpdateLetterAction
{
    /** @param array<string, mixed> $data */
    public function execute(LetterDetail $letter, User $actor, string $operation, array $data = []): LetterDetail
    {
        if (! in_array($operation, ['verify', 'classify', 'process', 'handle', 'complete'], true)) {
            throw new InvalidArgumentException('Operasi surat tidak tersedia.');
        }

        return DB::transaction(function () use ($letter, $actor, $operation, $data): LetterDetail {
            $root = Submission::whereKey($letter->submission_id)->lockForUpdate()->firstOrFail();
            $record = $root->letterDetail()->lockForUpdate()->firstOrFail();
            $record->setRelation('submission', $root);
            $root->setRelation('letterDetail', $record);
            Gate::forUser($actor)->authorize($operation, $record);
            $from = $root->status;
            $event = match ($operation) {
                'verify' => 'LETTER_VERIFIED', 'classify' => 'LETTER_CLASSIFIED', 'process' => 'LETTER_PROCESSING', 'handle' => 'LETTER_HANDLED', 'complete' => 'LETTER_COMPLETED'
            };
            if ($operation === 'classify') {
                $validated = Validator::make($data, ['category' => ['required', Rule::enum(LetterCategory::class)]])->validate();
                if ($record->category?->value === $validated['category']) {
                    return $record;
                }
                $record->category = $validated['category'];
            } elseif ($operation === 'verify') {
                $record->verified_at = now();
                $root->update(['status' => 'IN_REVIEW']);
            } elseif ($operation === 'process') {
                $record->processed_at = now();
            } elseif ($operation === 'handle') {
                $validated = Validator::make($data, ['processing_note' => ['nullable', 'string', 'max:10000']])->validate();
                if ($record->currentDisposition) {
                    $record->currentDisposition->update(['handled_at' => now(), 'processing_note' => $validated['processing_note'] ?? null]);
                } else {
                    $record->fill(['handled_at' => now(), 'processing_note' => $validated['processing_note'] ?? null]);
                }
            } else {
                app(CompleteSubmissionAction::class)->execute($root, $actor, $from);
            }
            $record->save();
            if ($operation !== 'complete') {
                $root->histories()->create(['user_id' => $actor->id, 'action' => $event, 'from_status' => $from, 'to_status' => $root->status, 'notes' => $operation === 'handle' ? ($data['processing_note'] ?? null) : null]);
            }
            app(AuditRecorder::class)->record($event, $actor, $record, $record->assigned_division_id ?? $root->division_id);

            return $record->refresh();
        });
    }
}

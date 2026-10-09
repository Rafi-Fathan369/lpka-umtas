<?php

namespace App\Actions\Correspondence;

use App\Models\LetterDetail;
use App\Models\Submission;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Correspondence\LetterNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DisposeLetterAction
{
    /** @param array<string, mixed> $data */
    public function execute(LetterDetail $letter, User $actor, array $data): void
    {
        DB::transaction(function () use ($letter, $actor, $data): void {
            $root = Submission::whereKey($letter->submission_id)->lockForUpdate()->firstOrFail();
            $record = $root->letterDetail()->lockForUpdate()->firstOrFail();
            $record->setRelation('submission', $root);
            $root->setRelation('letterDetail', $record);
            Gate::forUser($actor)->authorize('dispose', $record);
            $validated = Validator::make($data, ['recipient_id' => ['required', 'integer', 'exists:users,id'], 'note' => ['nullable', 'string', 'max:10000']])->validate();
            $recipient = User::whereKey($validated['recipient_id'])->lockForUpdate()->firstOrFail();
            $head = $recipient->hasRole('kepala_bagian');
            if ($recipient->hasRole('mahasiswa') || ! $recipient->hasVerifiedEmail() || ! $recipient->canAccessApplication() || ! $recipient->can('view-submission') || ! ($head ? $recipient->can('review-division-submission') : ($recipient->hasRole('kepala_lpka') && $recipient->can('approve-head-submission')))) {
                throw ValidationException::withMessages(['recipient_id' => 'Penerima harus Kepala Bagian/Kepala LPKA aktif, terverifikasi, dan memiliki kewenangan.']);
            }
            if ($root->confidential() && ! $head) {
                throw ValidationException::withMessages(['recipient_id' => 'Surat rahasia tidak dapat didisposisikan ke penerima ini.']);
            }
            $record->dispositions()->where('is_active', true)->update(['is_active' => false, 'revoked_at' => now(), 'revoked_by' => $actor->id, 'updated_at' => now()]);
            $record->dispositions()->create(['issued_by' => $actor->id, 'recipient_id' => $recipient->id, 'recipient_role' => $head ? 'kepala_bagian' : 'kepala_lpka', 'division_id' => $head ? $recipient->division_id : null, 'note' => $validated['note'] ?? null, 'is_active' => true]);
            $record->update(['assigned_division_id' => $head ? $recipient->division_id : null, 'processed_at' => null, 'handled_at' => null, 'processing_note' => null]);
            $root->histories()->create(['user_id' => $actor->id, 'action' => 'LETTER_DISPOSITIONED', 'from_status' => $root->status, 'to_status' => $root->status]);
            app(AuditRecorder::class)->record('LETTER_DISPOSITIONED', $actor, $record, $record->assigned_division_id ?? $root->division_id);
            app(LetterNotifier::class)->assigned($root, $recipient);
        });
    }
}

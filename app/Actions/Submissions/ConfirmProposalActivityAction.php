<?php

namespace App\Actions\Submissions;

use App\Models\ProposalFollowUp;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionWorkflowNotification;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SubmissionWorkflowNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ConfirmProposalActivityAction
{
    /** @param array<string, mixed> $data */
    public function execute(Submission $proposal, User $actor, string $operation, array $data): ProposalFollowUp
    {
        return DB::transaction(function () use ($proposal, $actor, $operation, $data): ProposalFollowUp {
            $proposal = Submission::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            $followUp = $proposal->proposalFollowUp()->lockForUpdate()->firstOrFail();
            $proposal->setRelation('proposalFollowUp', $followUp);
            Gate::forUser($actor)->authorize($operation === 'confirm' ? 'confirmActivity' : 'verifyActivity', $proposal);
            $input = Validator::make($data, [
                'actual_end_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d')],
                'reason' => [Rule::requiredIf($operation === 'correct'), 'nullable', 'string', 'max:2000'],
                'operation' => [Rule::in(['confirm', 'verify', 'correct'])],
            ], ['actual_end_date.before_or_equal' => 'Tanggal selesai tidak boleh di masa depan.', 'reason.required' => 'Tuliskan alasan perbaikan tanggal.'])->validate();
            abort_unless(in_array($operation, ['confirm', 'verify', 'correct'], true), 422);
            if ($operation !== 'confirm') {
                abort_unless($followUp->actual_end_date?->format('Y-m-d') === $input['actual_end_date'], 409, 'Tanggal konfirmasi telah berubah. Muat ulang halaman.');
            }
            $attributes = match ($operation) {
                'confirm' => ['actual_end_date' => $input['actual_end_date'], 'confirmed_by' => $actor->id, 'confirmed_at' => now(), 'confirmation_status' => 'PENDING', 'correction_reason' => null],
                'correct' => ['confirmation_status' => 'CORRECTION', 'correction_reason' => $input['reason'], 'verified_by' => null, 'verified_at' => null, 'due_at' => null],
                'verify' => ['confirmation_status' => 'VERIFIED', 'verified_by' => $actor->id, 'verified_at' => now(),
                    'due_at' => CarbonImmutable::createFromFormat('!Y-m-d', $input['actual_end_date'], 'Asia/Jakarta')->addDays($followUp->deadline_days)->setTime(23, 59, 59)->utc()],
            };
            if ($operation === 'verify') {
                abort_unless($followUp->confirmation_status === 'PENDING', 409, 'Tanggal sudah diverifikasi.');
            }
            ProposalFollowUp::whereKey($followUp->id)->update($attributes + ['updated_at' => now()]);
            $event = match ($operation) {
                'confirm' => 'ACTIVITY_COMPLETION_CONFIRMED', 'correct' => 'ACTIVITY_DATE_CORRECTION_REQUESTED', 'verify' => 'ACTIVITY_COMPLETION_VERIFIED',
            };
            $proposal->histories()->create(['user_id' => $actor->id, 'action' => $event, 'from_status' => $proposal->status, 'to_status' => $proposal->status,
                'notes' => 'Tanggal selesai aktual: '.$input['actual_end_date'].($operation === 'correct' ? '. Alasan: '.$input['reason'] : '').($operation === 'verify' ? '. Batas LPJ: '.$attributes['due_at']->setTimezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB (H+'.$followUp->deadline_days.').' : '')]);
            app(AuditRecorder::class)->record($event, $actor, $proposal, $proposal->division_id);
            if ($operation === 'confirm') {
                foreach (User::role('super_admin')->where('is_active', true)->get() as $admin) {
                    if (Gate::forUser($admin)->allows('verifyActivity', $proposal->fresh())) {
                        $admin->notify(new SubmissionWorkflowNotification('activity_verification_required', $proposal->id, $proposal->status, 'Tanggal selesai kegiatan menunggu verifikasi.'));
                    }
                }
            } else {
                app(SubmissionWorkflowNotifier::class)->applicant($proposal, strtolower($event), $proposal->status,
                    $operation === 'verify' ? 'Tanggal kegiatan telah diverifikasi. Unggah LPJ melalui halaman proposal.' : 'Tanggal selesai kegiatan perlu diperbaiki. Buka proposal untuk melihat alasan.');
            }

            return $followUp->fresh();
        });
    }
}

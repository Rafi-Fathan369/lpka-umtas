<?php

namespace App\Services\Integrations;

use App\Models\IntegrationLog;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class IntegrationLogRecorder
{
    public const OPERATIONS = ['siakad' => ['student_lookup'], 'tracer' => ['alumni_lookup'], 'email' => ['submission_notice'], 'whatsapp' => ['message_delivery'], 'sso' => ['identity_verification']];

    public const EVENTS = ['submitted', 'revision_requested', 'completed', 'rejected'];

    public const ERRORS = [
        'DISABLED' => 'Integrasi dinonaktifkan atau belum dikonfigurasi.',
        'SUBJECT_UNAVAILABLE' => 'Objek tidak lagi tersedia.',
        'AUTHORIZATION_REVOKED' => 'Otorisasi pemohon tidak lagi berlaku.',
        'IDENTIFIER_UNAVAILABLE' => 'Identitas untuk pencarian belum tersedia.',
        'RECIPIENT_UNAVAILABLE' => 'Penerima tidak memenuhi syarat pengiriman.',
        'PROVIDER_ERROR' => 'Operasi belum berhasil; percobaan dibatasi.',
        'QUEUE_UNAVAILABLE' => 'Permintaan belum dapat masuk antrean.',
        'JOB_FAILED' => 'Pekerjaan berhenti setelah kegagalan atau batas waktu.',
    ];

    /** @param array<string, mixed> $metadata */
    public function start(string $integration, string $operation, string $key, ?Model $subject = null, ?User $actor = null, array $metadata = []): IntegrationLog
    {
        if (! in_array($operation, self::OPERATIONS[$integration] ?? [], true) || ! preg_match('/^[a-f0-9]{64}$/D', $key)
            || ($subject !== null && ! $subject instanceof User && ! $subject instanceof Submission)) {
            throw new InvalidArgumentException('Operasi integrasi tidak valid.');
        }

        $log = IntegrationLog::firstOrCreate(['idempotency_key' => $key], [
            'integration' => $integration, 'operation' => $operation, 'direction' => 'OUTBOUND', 'status' => 'PENDING',
            'subject_type' => $subject === null ? null : class_basename($subject), 'subject_id' => $subject?->getKey(),
            'requested_by' => $actor?->id, 'metadata' => $this->sanitize($metadata),
        ]);
        if ($log->integration !== $integration || $log->operation !== $operation || $log->subject_type !== ($subject === null ? null : class_basename($subject))
            || $log->subject_id !== $subject?->getKey() || $log->requested_by !== $actor?->id) {
            throw new InvalidArgumentException('Kunci permintaan sudah digunakan untuk operasi berbeda.');
        }

        return $log;
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, bool|string>
     */
    public function sanitize(array $metadata): array
    {
        $safe = [];
        if (isset($metadata['found']) && is_bool($metadata['found'])) {
            $safe['found'] = $metadata['found'];
        }
        if (isset($metadata['event']) && in_array($metadata['event'], self::EVENTS, true)) {
            $safe['event'] = $metadata['event'];
        }

        return $safe;
    }

    public function fail(int $id, string $code): void
    {
        IntegrationLog::whereKey($id)->where('status', 'PENDING')->update([
            'status' => 'FAILED', 'error_code' => isset(self::ERRORS[$code]) ? $code : 'JOB_FAILED',
            'finished_at' => now(), 'reserved_until' => null,
        ]);
    }
}

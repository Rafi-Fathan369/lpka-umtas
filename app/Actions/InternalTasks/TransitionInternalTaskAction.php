<?php

namespace App\Actions\InternalTasks;

use App\Enums\InternalTaskStatus as Status;
use App\Models\InternalTask;
use App\Models\OutgoingDocumentEntry;
use App\Models\User;
use App\Notifications\InternalTaskNotification;
use App\Services\Audit\AuditRecorder;
use App\Services\InternalTasks\InternalTaskFiles;
use App\Services\InternalTasks\InternalTaskInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class TransitionInternalTaskAction
{
    public const OPERATIONS = ['start', 'upload', 'submit', 'revision', 'approve', 'deliver', 'complete'];

    /** @param array<string, mixed> $data */
    public function execute(InternalTask $task, User $actor, string $operation, array $data = []): InternalTask
    {
        if (! in_array($operation, self::OPERATIONS, true)) {
            throw new InvalidArgumentException('Operasi tugas tidak tersedia.');
        }
        $paths = [];
        try {
            return DB::transaction(function () use ($task, $actor, $operation, $data, &$paths): InternalTask {
                $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                $task = InternalTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize($operation, $task);
                $input = Validator::make($data, app(InternalTaskInput::class)->transitionRules($operation), ['required' => ':attribute wajib diisi.', 'prohibited' => 'Data ini ditentukan server.'])->validate();
                $from = $task->status;
                $file = null;
                $changes = ['updated_at' => now()];
                if ($operation === 'upload') {
                    $file = app(InternalTaskFiles::class)->store($task, $actor, $input['file'], 'DRAFT', $paths);
                } elseif ($operation === 'start') {
                    $changes['status'] = Status::IN_PROGRESS->value;
                } elseif ($operation === 'submit') {
                    $file = $task->files()->where('kind', 'DRAFT')->where('is_current', true)->first();
                    if (! $file || ($from === Status::REVISION_REQUIRED && $file->id === $task->review_file_id)) {
                        throw ValidationException::withMessages(['file' => 'Unggah PDF draf atau versi revisi baru sebelum mengirim untuk ditinjau.']);
                    }
                    app(InternalTaskFiles::class)->verify($file);
                    $changes += ['status' => Status::SUBMITTED_FOR_REVIEW->value, 'review_file_id' => $file->id];
                } elseif (in_array($operation, ['revision', 'approve'], true)) {
                    $file = $task->files()->whereKey($task->review_file_id)->where('kind', 'DRAFT')->where('is_current', true)->firstOrFail();
                    app(InternalTaskFiles::class)->verify($file);
                    $changes['status'] = $operation === 'revision' ? Status::REVISION_REQUIRED->value : Status::APPROVED->value;
                    if ($operation === 'approve') {
                        $changes += ['approved_file_id' => $file->id, 'approved_at' => now()];
                    }
                } else {
                    $file = $task->files()->whereKey($task->approved_file_id)->where('kind', 'DRAFT')->firstOrFail();
                    app(InternalTaskFiles::class)->verify($file);
                    if ($operation === 'deliver') {
                        $delivered = CarbonImmutable::createFromFormat('!Y-m-d\TH:i:s', $input['delivered_at'], 'Asia/Jakarta');
                        if (! $delivered || ! $task->approved_at || $delivered->utc()->lessThan($task->approved_at) || $delivered->utc()->greaterThan(CarbonImmutable::now('UTC'))) {
                            throw ValidationException::withMessages(['delivered_at' => 'Waktu penyerahan harus setelah persetujuan dan tidak boleh di masa depan.']);
                        }
                        if (($input['file'] ?? null) instanceof UploadedFile) {
                            app(InternalTaskFiles::class)->store($task, $actor, $input['file'], 'HANDOVER', $paths);
                        }
                        $changes += ['status' => Status::DELIVERED->value, 'delivered_at' => $delivered->utc(), 'handover_note' => $input['notes'] ?? null];
                    } else {
                        if (! $task->delivered_at) {
                            throw ValidationException::withMessages(['task' => 'Catat penyerahan fisik terlebih dahulu.']);
                        }
                        $changes += ['status' => Status::COMPLETED->value, 'completed_at' => now()];
                    }
                }
                // Ordinary model mutations are blocked; only this locked, authorized transition writes state.
                DB::table('internal_tasks')->where('id', $task->id)->update($changes);
                $task->refresh();
                $task->histories()->create(['actor_id' => $actor->id, 'operation' => strtoupper($operation), 'from_status' => $from->value, 'to_status' => $task->status->value, 'notes' => $input['notes'] ?? null, 'file_id' => $file?->id, 'created_at' => now()]);
                app(AuditRecorder::class)->record('INTERNAL_TASK_'.strtoupper($operation), $actor, $task, metadata: $file ? ['version' => $file->version] : []);
                if ($operation === 'complete') {
                    $entry = OutgoingDocumentEntry::create(['internal_task_id' => $task->id, 'approved_file_id' => $file->id, 'created_at' => now()]);
                    app(AuditRecorder::class)->record('OUTGOING_DOCUMENT_INDEXED', $actor, $entry);
                }
                if (in_array($operation, ['submit', 'revision', 'approve', 'deliver', 'complete'], true)) {
                    $recipient = in_array($operation, ['revision', 'approve'], true) ? $task->assignee : $task->issuer;
                    $recipient->notify(new InternalTaskNotification($task->id, $operation, match ($operation) {
                        'submit' => 'Draf penugasan menunggu peninjauan.', 'revision' => 'Penugasan memerlukan revisi dokumen.',
                        'approve' => 'Dokumen penugasan disetujui. Penyerahan fisik belum dicatat.', 'deliver' => 'Penyerahan fisik dokumen telah dicatat.', default => 'Penugasan selesai dan surat keluar diarsipkan.',
                    }));
                }

                return $task;
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}

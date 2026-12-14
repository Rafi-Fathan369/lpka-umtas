<?php

namespace App\Actions\InternalTasks;

use App\Models\InternalTask;
use App\Models\User;
use App\Notifications\InternalTaskNotification;
use App\Policies\InternalTaskPolicy;
use App\Services\Audit\AuditRecorder;
use App\Services\InternalTasks\InternalTaskFiles;
use App\Services\InternalTasks\InternalTaskInput;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateInternalTaskAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, array $data): InternalTask
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($actor, $data, &$paths): InternalTask {
                $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize('create', InternalTask::class);
                $input = Validator::make($data, app(InternalTaskInput::class)->creationRules(), ['required' => ':attribute wajib diisi.', 'prohibited' => 'Data ini ditentukan server.'])->validate();
                $assignee = User::whereKey($input['assigned_to'])->lockForUpdate()->firstOrFail();
                if ($assignee->id === $actor->id || ! app(InternalTaskPolicy::class)->staff($assignee)) {
                    throw ValidationException::withMessages(['assigned_to' => 'Pilih Super Admin aktif, terverifikasi, dan berwenang.']);
                }
                $task = new InternalTask(array_intersect_key($input, array_flip(['title', 'instructions', 'destination_office', 'deadline'])));
                $task->issuer()->associate($actor);
                $task->assignee()->associate($assignee);
                $task->save();
                $file = ($input['file'] ?? null) instanceof UploadedFile ? app(InternalTaskFiles::class)->store($task, $actor, $input['file'], 'INSTRUCTION', $paths) : null;
                $task->histories()->create(['actor_id' => $actor->id, 'operation' => 'ASSIGNED', 'to_status' => 'ASSIGNED', 'file_id' => $file?->id, 'created_at' => now()]);
                app(AuditRecorder::class)->record('INTERNAL_TASK_ASSIGNED', $actor, $task);
                $assignee->notify(new InternalTaskNotification($task->id, 'assigned', 'Anda menerima penugasan internal baru.'));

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

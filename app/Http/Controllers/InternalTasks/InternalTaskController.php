<?php

namespace App\Http\Controllers\InternalTasks;

use App\Actions\InternalTasks\CreateInternalTaskAction;
use App\Actions\InternalTasks\TransitionInternalTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\InternalTasks\CreateInternalTaskRequest;
use App\Http\Requests\InternalTasks\InternalTaskIndexRequest;
use App\Http\Requests\InternalTasks\TransitionInternalTaskRequest;
use App\Models\InternalTask;
use App\Models\InternalTaskFileVersion;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\InternalTasks\InternalTaskFiles;
use App\Services\InternalTasks\InternalTaskQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InternalTaskController extends Controller
{
    public function index(InternalTaskIndexRequest $request, InternalTaskQuery $query): View
    {
        return view('internal-tasks.index', $query->execute($this->actor($request), $request->validated()));
    }

    public function create(InternalTaskQuery $query): View
    {
        Gate::authorize('create', InternalTask::class);

        return view('internal-tasks.create', ['assignees' => $query->assignees()]);
    }

    public function store(CreateInternalTaskRequest $request, CreateInternalTaskAction $action): RedirectResponse
    {
        try {
            $task = $action->execute($this->actor($request), $request->validated());
        } catch (AuthorizationException|ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return $this->failed($exception);
        }

        return to_route('internal-tasks.show', $task)->with('status', 'Penugasan diberikan kepada admin yang dipilih.');
    }

    public function show(InternalTask $task): View
    {
        Gate::authorize('view', $task);
        $task->load(['issuer:id,name', 'assignee:id,name', 'approvedFile', 'outgoingEntry']);
        $files = $task->files()->with('uploader:id,name')->paginate(20, ['*'], 'files_page')->withQueryString();
        $histories = $task->histories()->with('actor:id,name')->paginate(20, ['*'], 'history_page')->withQueryString();

        return view('internal-tasks.show', compact('task', 'files', 'histories'));
    }

    public function transition(TransitionInternalTaskRequest $request, InternalTask $task, string $operation, TransitionInternalTaskAction $action): RedirectResponse
    {
        try {
            $action->execute($task, $this->actor($request), $operation, $request->validated());
        } catch (AuthorizationException|ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return $this->failed($exception);
        }

        return to_route('internal-tasks.show', $task)->with('status', 'Penugasan diperbarui melalui transisi yang berwenang.');
    }

    public function download(Request $request, InternalTaskFileVersion $file, InternalTaskFiles $files, AuditRecorder $audit): StreamedResponse
    {
        Gate::authorize('download', $file);
        try {
            $files->verify($file);
            $audit->record('INTERNAL_TASK_FILE_DOWNLOADED', $this->actor($request), $file, metadata: ['version' => $file->version]);
        } catch (ValidationException) {
            abort(404);
        } catch (Throwable $exception) {
            Log::warning('INTERNAL_TASK_DOWNLOAD_FAILED', ['exception_type' => class_basename($exception)]);
            abort(503, 'Dokumen sementara tidak tersedia.');
        }

        return Storage::disk('submissions')->download($file->file_path, $file->original_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }

    private function failed(Throwable $exception): RedirectResponse
    {
        Log::warning('INTERNAL_TASK_WRITE_FAILED', ['exception_type' => class_basename($exception)]);

        return back()->withErrors(['task' => 'Penugasan belum berhasil disimpan. Silakan coba kembali atau hubungi pengelola.']);
    }
}

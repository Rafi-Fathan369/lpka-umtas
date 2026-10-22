<?php

namespace App\Http\Controllers\Achievements;

use App\Actions\Achievements\SaveAchievementAction;
use App\Actions\Achievements\SaveAchievementOptionAction;
use App\Actions\Achievements\TransitionAchievementAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievements\AchievementIndexRequest;
use App\Http\Requests\Achievements\AchievementTransitionRequest;
use App\Http\Requests\Achievements\SaveAchievementOptionRequest;
use App\Http\Requests\Achievements\SaveAchievementRequest;
use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Models\AchievementOption;
use App\Models\User;
use App\Services\Achievements\AchievementAccess;
use App\Services\Achievements\AchievementExcel;
use App\Services\Achievements\AchievementFiles;
use App\Services\Achievements\AchievementQuery;
use App\Services\Audit\AuditRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AchievementController extends Controller
{
    public function index(AchievementIndexRequest $request, AchievementQuery $query): View|JsonResponse
    {
        $tab = (string) $request->query('tab', app(AchievementAccess::class)->role($this->actor($request)) === 'head' ? 'analytics' : 'data');
        abort_unless(in_array($tab, ['data', 'analytics', 'recap', 'masters'], true), 404);
        if ($tab === 'recap') {
            Gate::authorize('report', Achievement::class);
        }
        if ($tab === 'masters') {
            Gate::authorize('masters', Achievement::class);
        }
        $filters = $request->validated();
        if ($tab === 'recap' && ! $request->has('status')) {
            $filters['status'] = 'VERIFIED';
        }
        $data = [...$query->page($this->actor($request), $filters), 'tab' => $tab];
        if ($request->wantsJson()) {
            return response()->json(['html' => view('achievements.results', $data)->render()]);
        }

        return view('achievements.index', $data);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Achievement::class);

        return $this->form($request, new Achievement(['entry_token' => (string) Str::uuid(), 'year' => now()->year, 'revision' => 1]));
    }

    public function edit(Request $request, Achievement $achievement): View
    {
        Gate::authorize('update', $achievement);

        return $this->form($request, $achievement);
    }

    private function form(Request $request, Achievement $achievement): View
    {
        $achievement->load(['participants', 'advisers', 'files', 'owner']);

        return view('achievements.form', ['record' => $achievement, 'actor' => $this->actor($request), 'role' => app(AchievementAccess::class)->role($this->actor($request)), 'options' => AchievementOption::orderBy('sort_order')->get()->groupBy('group')]);
    }

    public function store(SaveAchievementRequest $request, SaveAchievementAction $action): RedirectResponse
    {
        $record = $action->execute($this->actor($request), $request->payload());

        return to_route('achievements.show', $record)->with('status', 'Prestasi tersimpan dan langsung tercatat. Status: Belum Diverifikasi.');
    }

    public function update(SaveAchievementRequest $request, Achievement $achievement, SaveAchievementAction $action): RedirectResponse
    {
        $record = $action->execute($this->actor($request), $request->payload(), $achievement);

        return to_route('achievements.show', $record)->with('status', 'Perubahan prestasi tersimpan.');
    }

    public function show(Achievement $achievement): View
    {
        Gate::authorize('view', $achievement);
        $achievement->load(['participants', 'advisers', 'level', 'category', 'rank', 'participation', 'format', 'entrant', 'owner', 'verifier']);

        return view('achievements.show', ['record' => $achievement, 'files' => $achievement->files()->paginate(20, ['*'], 'files_page')->withQueryString(), 'histories' => $achievement->histories()->with('actor:id,name')->paginate(20, ['*'], 'history_page')->withQueryString(), 'verifications' => $achievement->verifications()->with('actor:id,name')->paginate(20, ['*'], 'verification_page')->withQueryString()]);
    }

    public function transition(AchievementTransitionRequest $request, Achievement $achievement, string $operation, TransitionAchievementAction $action): RedirectResponse
    {
        $action->execute($achievement, $this->actor($request), $operation, $request->only(['revision', 'reason', 'confirmed', 'is_reported']));

        return to_route('achievements.show', $achievement)->with('status', 'Prestasi diperbarui melalui tindakan yang berwenang.');
    }

    public function students(Request $request): JsonResponse
    {
        Gate::authorize('masters', Achievement::class);
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']]);
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $data['q']).'%';

        return response()->json(['students' => User::role('mahasiswa')->where('is_active', true)->whereNotNull('email_verified_at')->whereNotNull('nim')->has('roles', '=', 1)->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("nim LIKE ? ESCAPE '!'", [$term]))->orderBy('name')->limit(15)->get(['id', 'name', 'nim', 'study_program'])]);
    }

    public function option(SaveAchievementOptionRequest $request, SaveAchievementOptionAction $action, ?AchievementOption $option = null): RedirectResponse
    {
        $action->execute($this->actor($request), $request->only(['group', 'code', 'name', 'classification', 'sort_order', 'is_active']), $option);

        return to_route('achievements.index', ['tab' => 'masters'])->with('status', 'Master prestasi disimpan.');
    }

    public function export(AchievementIndexRequest $request, AchievementExcel $excel): BinaryFileResponse
    {
        $filters = $request->validated();
        if (! $request->has('status')) {
            $filters['status'] = 'VERIFIED';
        }

        return $excel->download($this->actor($request), $filters);
    }

    public function file(Request $request, AchievementFile $file, AchievementFiles $files): StreamedResponse
    {
        Gate::authorize('view', $file);
        $files->verify($file);
        app(AuditRecorder::class)->record('ACHIEVEMENT_FILE_VIEWED', $this->actor($request), $file, metadata: ['version' => $file->version]);
        $headers = ['Content-Type' => $file->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "sandbox; default-src 'none'", 'Referrer-Policy' => 'no-referrer'];

        return $request->boolean('download') ? Storage::disk('submissions')->download($file->file_path, $file->original_name, $headers) : Storage::disk('submissions')->response($file->file_path, $file->original_name, $headers, 'inline');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}

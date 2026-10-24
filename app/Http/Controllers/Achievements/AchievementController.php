<?php

namespace App\Http\Controllers\Achievements;

use App\Actions\Achievements\RecoverableAchievementAction;
use App\Actions\Achievements\SaveAchievementAction;
use App\Actions\Achievements\SaveAchievementOptionAction;
use App\Actions\Achievements\TransitionAchievementAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievements\AchievementIndexRequest;
use App\Http\Requests\Achievements\AchievementSettingsRequest;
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
use App\Services\Achievements\AchievementLeaderboard;
use App\Services\Achievements\AchievementQuery;
use App\Services\Achievements\AchievementScoring;
use App\Services\Achievements\AchievementSettings;
use App\Services\Achievements\LeaderboardSettings;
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
        abort_unless(in_array($tab, ['data', 'analytics', 'recap', 'masters', 'leaderboard', 'settings'], true), 404);
        if ($tab === 'recap') {
            Gate::authorize('recap', Achievement::class);
        }
        if (in_array($tab, ['masters', 'settings'], true)) {
            Gate::authorize('masters', Achievement::class);
        }
        $filters = $request->validated();
        if ($tab === 'recap' && ! $request->has('status')) {
            $filters['status'] = 'VERIFIED';
        }
        $data = [...$query->page($this->actor($request), $filters), 'tab' => $tab];
        if ($tab === 'leaderboard') {
            $data += app(AchievementLeaderboard::class)->page($this->actor($request), $filters);
        }
        if ($tab === 'settings') {
            $yearId = $request->integer('academic_year_id') ?: $request->integer('edit_period') ?: null;
            $data['leaderboardSettings'] = app(LeaderboardSettings::class)->form($this->actor($request), $yearId, $request->boolean('new_year'));
        }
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

    public function show(Request $request, Achievement $achievement): View
    {
        Gate::authorize('view', $achievement);
        $achievement->load(['participants', 'advisers', 'level', 'category', 'rank', 'participation', 'format', 'entrant', 'owner', 'verifier', 'academicYear.policy']);
        $scores = app(AchievementScoring::class)->current()->where('s.achievement_id', $achievement->id)->get(['s.participant_name', 's.base_points', 's.points_cents', 's.group_method', 's.policy_id']);
        $achievement->setAttribute('member_points_cents', $scores->max('points_cents'));
        $achievement->setAttribute('point_state', app(AchievementScoring::class)->explain($achievement, app(AchievementScoring::class)->periods()));

        return view('achievements.show', ['record' => $achievement, 'similar' => app(AchievementQuery::class)->similar($achievement, $this->actor($request)),
            'scores' => $scores,
            'files' => $achievement->files()->paginate(20, ['*'], 'files_page')->withQueryString(), 'histories' => $achievement->histories()->with('actor:id,name')->paginate(20, ['*'], 'history_page')->withQueryString(), 'verifications' => $achievement->verifications()->with('actor:id,name')->paginate(20, ['*'], 'verification_page')->withQueryString()]);
    }

    public function removal(AchievementTransitionRequest $request, Achievement $achievement, string $operation, RecoverableAchievementAction $action): RedirectResponse
    {
        $record = $action->execute($achievement, $this->actor($request), $operation, $request->validated());

        return $operation === 'delete'
            ? to_route('achievements.index', ['deleted' => '1'])->with('status', 'Prestasi dihapus. Poin dan statistik diperbarui; bukti tetap tersimpan untuk pemulihan.')
            : to_route('achievements.show', $record)->with('status', 'Prestasi dipulihkan. Eligibility poin diperiksa kembali.');
    }

    public function transition(AchievementTransitionRequest $request, Achievement $achievement, string $operation, TransitionAchievementAction $action): RedirectResponse
    {
        $action->execute($achievement, $this->actor($request), $operation, $request->validated());

        return to_route('achievements.show', $achievement)->with('status', 'Prestasi diperbarui melalui tindakan yang berwenang.');
    }

    public function students(Request $request): JsonResponse
    {
        Gate::authorize('report', Achievement::class);
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']]);
        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $data['q']).'%';

        return response()->json(['students' => User::role('mahasiswa')->where('is_active', true)->whereNotNull('email_verified_at')->whereNotNull('nim')->has('roles', '=', 1)->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("nim LIKE ? ESCAPE '!'", [$term])->orWhereRaw("study_program LIKE ? ESCAPE '!'", [$term]))->orderBy('name')->limit(15)->get(['id', 'name', 'nim', 'study_program'])]);
    }

    public function settings(AchievementSettingsRequest $request, string $operation, AchievementSettings $settings): RedirectResponse
    {
        if ($operation === 'save') {
            $period = app(LeaderboardSettings::class)->save($this->actor($request), $request->payload());

            return to_route('achievements.index', ['tab' => 'settings', 'academic_year_id' => $period->id])->with('status', 'Pengaturan tersimpan. Poin dan leaderboard diperbarui.');
        }
        $settings->execute($this->actor($request), $operation, $request->payload());

        return to_route('achievements.index', ['tab' => 'settings'])->with('status', 'Pengaturan tersimpan. Perubahan dan alasan tercatat dalam riwayat.');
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

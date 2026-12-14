<?php

namespace App\Http\Controllers\Reporting;

use App\Actions\Reporting\SaveReportArchiveAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\ArchiveIndexRequest;
use App\Http\Requests\Reporting\ReplaceReportFileRequest;
use App\Http\Requests\Reporting\SaveReportArchiveRequest;
use App\Models\Division;
use App\Models\ReportArchive;
use App\Models\ReportArchiveFileVersion;
use App\Models\ReportType;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Reporting\ArchiveQuery;
use App\Services\Reporting\ReportAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportArchiveController extends Controller
{
    public function index(ArchiveIndexRequest $request, ArchiveQuery $query): View
    {
        return view('reporting.archives.index', $query->execute($this->actor($request), $request->validated()));
    }

    public function create(): View
    {
        Gate::authorize('create', ReportArchive::class);

        return $this->form(new ReportArchive(['year' => now()->year, 'reporting_period_type' => 'ANNUAL', 'is_active' => true]));
    }

    public function edit(ReportArchive $archive): View
    {
        Gate::authorize('update', $archive);

        return $this->form($archive);
    }

    private function form(ReportArchive $archive): View
    {
        $actor = $this->actor(request());
        $divisions = Division::query();
        if ($actor->hasRole('kepala_bagian')) {
            $division = $actor->division()->firstOrFail();
            $divisions->whereKey($division->id);
            if (! $archive->exists) {
                $archive->division()->associate($division);
            }
        } elseif (! app(ReportAccess::class)->administrator($actor)) {
            $divisions->whereRaw('1=0');
        }

        return view('reporting.archives.form', ['archive' => $archive, 'types' => ReportType::where('is_active', true)->orWhere('id', $archive->report_type_id)->orderBy('name')->get(), 'divisions' => $divisions->orderBy('name')->get()]);
    }

    public function show(ReportArchive $archive): View
    {
        Gate::authorize('view', $archive);

        return view('reporting.archives.show', ['archive' => $archive->load(['reportType', 'division', 'uploader']), 'files' => $archive->files()->with('uploader:id,name')->paginate(20)]);
    }

    public function store(SaveReportArchiveRequest $request, SaveReportArchiveAction $action): RedirectResponse
    {
        $archive = $action->execute(null, $this->actor($request), $request->validated());

        return to_route('report-archives.show', $archive)->with('status', 'Arsip laporan tersimpan.');
    }

    public function update(SaveReportArchiveRequest $request, ReportArchive $archive, SaveReportArchiveAction $action): RedirectResponse
    {
        $action->execute($archive, $this->actor($request), $request->validated());

        return to_route('report-archives.show', $archive)->with('status', 'Metadata arsip tersimpan.');
    }

    public function replace(ReplaceReportFileRequest $request, ReportArchive $archive, SaveReportArchiveAction $action): RedirectResponse
    {
        $action->execute($archive, $this->actor($request), $request->validated());

        return to_route('report-archives.show', $archive)->with('status', 'Versi baru tersimpan. Versi sebelumnya dipertahankan.');
    }

    public function download(Request $request, ReportArchiveFileVersion $file, AuditRecorder $audit): StreamedResponse
    {
        Gate::authorize('download', $file);
        // Only generated paths from this domain can resolve on its dedicated disk.
        abort_unless(preg_match('#^archives/[0-9]+/[a-f0-9]{40}\.(pdf|docx|xlsx)$#D', $file->file_path) === 1
            && str_starts_with($file->file_path, 'archives/'.$file->report_archive_id.'/') && Storage::disk('report_archives')->exists($file->file_path), 404);
        $audit->record('REPORT_FILE_DOWNLOADED', $this->actor($request), $file, $file->reportArchive->division_id, ['version' => $file->version]);

        return Storage::disk('report_archives')->download($file->file_path, $file->original_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

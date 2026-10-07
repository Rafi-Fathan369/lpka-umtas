<?php

namespace App\Http\Controllers\Reporting;

use App\Actions\Reporting\SaveReportTypeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\SaveReportTypeRequest;
use App\Models\ReportType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReportTypeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ReportType::class);

        return view('reporting.types', ['types' => ReportType::orderBy('name')->paginate(20)]);
    }

    public function store(SaveReportTypeRequest $request, SaveReportTypeAction $action): RedirectResponse
    {
        return $this->save($request, $action);
    }

    public function update(SaveReportTypeRequest $request, ReportType $type, SaveReportTypeAction $action): RedirectResponse
    {
        return $this->save($request, $action, $type);
    }

    private function save(SaveReportTypeRequest $request, SaveReportTypeAction $action, ?ReportType $type = null): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($type, $actor, $request->validated());

        return to_route('report-types.index')->with('status', 'Jenis laporan tersimpan.');
    }
}

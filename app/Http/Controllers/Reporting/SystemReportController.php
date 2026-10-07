<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\SystemReportRequest;
use App\Models\User;
use App\Services\Reporting\ReportCsvExport;
use App\Services\Reporting\ReportStatisticsQuery;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemReportController extends Controller
{
    public function index(SystemReportRequest $request, ReportStatisticsQuery $query): View
    {
        return view('reporting.statistics', $query->execute($this->actor($request), $request->validated()));
    }

    public function export(SystemReportRequest $request, ReportCsvExport $export): StreamedResponse
    {
        return $export->execute($this->actor($request), $request->validated());
    }

    private function actor(SystemReportRequest $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}

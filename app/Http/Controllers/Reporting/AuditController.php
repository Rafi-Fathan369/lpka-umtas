<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reporting\AuditIndexRequest;
use App\Models\User;
use App\Services\Audit\AuditQuery;
use Illuminate\Contracts\View\View;

class AuditController extends Controller
{
    public function index(AuditIndexRequest $request, AuditQuery $query): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return view('reporting.audit', $query->execute($actor, $request->validated()));
    }
}

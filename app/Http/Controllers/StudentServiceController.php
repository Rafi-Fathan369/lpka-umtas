<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentServiceIndexRequest;
use App\Http\Requests\StudentServiceShowRequest;
use App\Models\Submission;
use App\Services\PublicWebsite\PublicServicePresentation;
use App\Services\PublicWebsite\PublicSiteQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class StudentServiceController extends Controller
{
    public function __invoke(StudentServiceIndexRequest $request, PublicSiteQuery $query): View
    {
        if ($request->input('tab') === 'applications') {
            Gate::authorize('viewAny', Submission::class);

            return view('dashboards.student-service-catalogue', ['tab' => 'applications', 'applications' => Submission::operational()
                ->where('user_id', $request->user()?->id)->with(['serviceType', 'latestApplicantComment'])->latest('id')->paginate(15)->withQueryString()]);
        }

        return view('dashboards.student-service-catalogue', $query->catalogue($request->validated(), student: true) + ['tab' => 'catalogue']);
    }

    public function show(StudentServiceShowRequest $request, PublicSiteQuery $query, string $slug): View
    {
        $service = $query->studentService($slug);

        return view('dashboards.student-service-detail', ['service' => $service, 'externalUrl' => $service->externalSubmissionUrl(), 'intake' => app(PublicServicePresentation::class)->describe($service)]);
    }
}

<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\CreateSubmissionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\StoreSubmissionRequest;
use App\Http\Requests\Submissions\TrackGuestSubmissionRequest;
use App\Models\ServiceType;
use App\Models\Submission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GuestSubmissionController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $services = ServiceType::guestEnabled()->orderBy('name')->get();
        $service = $services->firstWhere('id', $request->integer('service_type_id'));
        abort_if($request->filled('service_type_id') && ! $service, 404);

        return view('submissions.guest-create', compact('services', 'service') + ['guest' => true]);
    }

    public function store(StoreSubmissionRequest $request, CreateSubmissionAction $action): RedirectResponse
    {
        $submission = $action->execute(ServiceType::findOrFail($request->integer('service_type_id')), $request->validated(), $request->uploads(), null, true);

        return to_route('guest-submissions.receipt')->with('tracking_code', $submission->tracking_code);
    }

    public function receipt(): View
    {
        return view('submissions.guest-receipt');
    }

    public function tracking(): View
    {
        return view('submissions.guest-tracking', ['result' => null]);
    }

    public function track(TrackGuestSubmissionRequest $request): View
    {
        $submission = Submission::operational()->whereNull('user_id')->where('form_profile', '!=', 'CORRESPONDENCE')->where('tracking_code', $request->string('tracking_code')->toString())->first();
        $verified = $submission && (
            ($request->filled('email') && hash_equals(strtolower($submission->guest_email ?? ''), strtolower($request->string('email')->toString())))
            || ($request->filled('nim') && hash_equals($submission->guest_nim ?? '', $request->string('nim')->toString()))
        );
        if (! $submission || ! $verified) {
            throw ValidationException::withMessages(['tracking_code' => 'Pengajuan tidak ditemukan atau identitas verifikasi tidak sesuai.']);
        }
        // Explicit allowlist: never pass the Eloquent record to a public template.
        $result = ['tracking_code' => $submission->tracking_code, 'status' => $submission->status, 'submitted_at' => $submission->submitted_at];
        if (! $submission->confidential()) {
            $result['service_name'] = $submission->serviceType->name;
            $result['comments'] = $submission->comments()->where('visibility', 'APPLICANT')->get(['body', 'created_at']);
            $result['history'] = $submission->histories()->get(['action', 'created_at']);
        }

        return view('submissions.guest-tracking', compact('result'));
    }
}

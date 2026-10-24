<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\SaveSubmissionSettingsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\SubmissionSettingsRequest;
use App\Models\SubmissionContactSetting;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubmissionCoordinationController extends Controller
{
    public function settings(Request $request): View
    {
        abort_unless($request->user() instanceof User && SubmissionContactSetting::canManage($request->user()), 403);

        return view('submissions.settings', ['contact' => SubmissionContactSetting::where('key', 'submission')->first()]);
    }

    public function saveSettings(SubmissionSettingsRequest $request, SaveSubmissionSettingsAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $request->validated());

        return to_route('submission-settings')->with('status', 'Kontak WhatsApp Admin disimpan.');
    }
}

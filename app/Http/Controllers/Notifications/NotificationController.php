<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('notifications.index', ['notifications' => $user->notifications()->latest()->paginate(25)]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $record = $user->notifications()->whereKey($notification)->firstOrFail();
        $submissionId = $record->data['submission_id'] ?? null;
        abort_unless(is_int($submissionId) || (is_string($submissionId) && ctype_digit($submissionId)), 404);
        $submission = Submission::findOrFail((int) $submissionId);
        Gate::authorize('view', $submission);
        $record->markAsRead();

        return to_route('submissions.show', $submission);
    }
}

<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\SaveSubmissionSettingsAction;
use App\Actions\Submissions\UpdateAdminFollowUpAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\SubmissionSettingsRequest;
use App\Http\Requests\Submissions\UpdateAdminFollowUpRequest;
use App\Models\SubmissionAdminFollowUp;
use App\Models\SubmissionContactSetting;
use App\Models\User;
use App\Services\Submissions\ProposalV5;
use App\Services\Submissions\SubmissionAccessQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubmissionCoordinationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user() instanceof User && app(ProposalV5::class)->administrator($request->user()), 403);
        $data = $request->validate(['status' => ['nullable', Rule::in(array_keys(SubmissionAdminFollowUp::STATUSES))], 'kind' => ['nullable', Rule::in(['approved', 'revision_requested', 'rejected', 'note', 'meeting', 'hardcopy', 'return_admin'])], 'page' => ['nullable', 'integer', 'between:1,100000']]);
        $visible = app(SubmissionAccessQuery::class)->visibleTo($request->user())->select('submissions.id');
        $tasks = SubmissionAdminFollowUp::whereIn('submission_id', $visible)
            ->when(! empty($data['status']), fn ($q) => $q->where('status', $data['status']), fn ($q) => $q->where('status', '!=', 'DONE'))
            ->when(! empty($data['kind']), fn ($q) => $q->where('kind', $data['kind']))->with(['submission.serviceType', 'review'])->latest()->paginate(20)->withQueryString();

        return view('submissions.follow-ups', compact('tasks', 'data'));
    }

    public function update(UpdateAdminFollowUpRequest $request, SubmissionAdminFollowUp $task, UpdateAdminFollowUpAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $task, $request->validated('status'), $request->validated('notes'), (int) $request->validated('expected_revision'));

        return to_route('submissions.show', $task->submission)->with('status', 'Tindak lanjut Admin diperbarui. Keputusan Proposal tetap terpisah.');
    }

    public function settings(Request $request): View
    {
        abort_unless($request->user() instanceof User && app(ProposalV5::class)->administrator($request->user()) && $request->user()->can('manage-settings'), 403);

        return view('submissions.settings', ['contact' => SubmissionContactSetting::where('key', 'submission')->first()]);
    }

    public function saveSettings(SubmissionSettingsRequest $request, SaveSubmissionSettingsAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->execute($actor, $request->validated());

        if ($request->validated('operation') === 'proposal') {
            return to_route('services.edit', ['serviceType' => $request->integer('service_type_id'), 'tab' => 'settings'])->with('status', 'Jalur Proposal disimpan. Pengajuan historis tidak berubah.');
        }

        return to_route('submission-settings')->with('status', 'Kontak WhatsApp Admin disimpan.');
    }
}

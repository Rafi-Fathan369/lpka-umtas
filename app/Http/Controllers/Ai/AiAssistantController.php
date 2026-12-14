<?php

namespace App\Http\Controllers\Ai;

use App\DTOs\Ai\AiResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AiDocumentRequest;
use App\Http\Requests\Ai\AiPromptRequest;
use App\Http\Requests\Ai\AiQuestionnaireRequest;
use App\Http\Requests\Ai\AiReportRequest;
use App\Models\Questionnaire;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Services\Ai\AiAssistance;
use App\Services\PublicWebsite\PublicSiteQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AiAssistantController extends Controller
{
    public function panel(): View
    {
        return view('ai.panel');
    }

    public function publicIndex(): View
    {
        return view('ai.public', app(PublicSiteQuery::class)->navigation());
    }

    public function index(): View
    {
        Gate::authorize('useAi');

        return view('ai.assistant');
    }

    public function answer(AiPromptRequest $request, AiAssistance $assistance): View|JsonResponse
    {
        $actor = $request->user();

        return $this->result($request, $assistance->publicAnswer($actor instanceof User ? $actor : null, $request->string('question')->toString(), $request->string('feature')->toString(), (string) $request->ip(), $request->validated('history', [])), $request->routeIs('ai.public.answer'));
    }

    public function document(AiDocumentRequest $request, SubmissionFile $file, AiAssistance $assistance): View|JsonResponse
    {
        return $this->result($request, $assistance->document($this->actor($request), $file, $request->string('mode')->toString()));
    }

    public function report(AiReportRequest $request, AiAssistance $assistance): View|JsonResponse
    {
        return $this->result($request, $assistance->report($this->actor($request), $request->string('question')->toString(), $request->validated()));
    }

    public function questionnaire(AiQuestionnaireRequest $request, Questionnaire $questionnaire, AiAssistance $assistance): View|JsonResponse
    {
        return $this->result($request, $assistance->questionnaire($this->actor($request), $questionnaire, $request->boolean('include_text')));
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function result(Request $request, AiResult $result, bool $public = false): View|JsonResponse
    {
        return $request->expectsJson() ? response()->json(['status' => $result->status, 'text' => $result->text, 'sources' => $result->sources, 'suggestions' => $result->suggestions, 'notice' => $result->notice(), 'kind' => $result->kind])
            : view($public ? 'ai.public' : 'ai.assistant', array_merge(compact('result'), $public ? app(PublicSiteQuery::class)->navigation() : []));
    }
}

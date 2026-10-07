<?php

namespace App\Http\Controllers\Questionnaires;

use App\Actions\Questionnaires\SubmitQuestionnaireResponseAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Questionnaires\SubmitQuestionnaireRequest;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PublicQuestionnaireController extends Controller
{
    public function index(): View
    {
        return view('public.questionnaires', ['questionnaires' => Questionnaire::available()->latest('created_at')->paginate(12, ['title', 'slug', 'description', 'access_type', 'ends_at'])]);
    }

    public function show(Request $request, Questionnaire $questionnaire): View|RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);
        if ($questionnaire->access_type === 'AUTHENTICATED' && $request->user() === null) {
            return redirect()->guest(route('login'));
        }
        Gate::authorize('answer', $questionnaire);

        return view('public.questionnaire-form', ['questionnaire' => $questionnaire->load('questions.options')]);
    }

    public function store(SubmitQuestionnaireRequest $request, Questionnaire $questionnaire, SubmitQuestionnaireResponseAction $action): RedirectResponse
    {
        $actor = $request->user();
        $action->execute($questionnaire, $actor instanceof User ? $actor : null, $request->validated());

        return to_route('public.questionnaire-receipt')->with('questionnaire_title', $questionnaire->title);
    }

    public function receipt(Request $request): View|RedirectResponse
    {
        $title = $request->session()->get('questionnaire_title');
        if (! is_string($title)) {
            return to_route('public.questionnaires');
        }

        return view('public.questionnaire-receipt', compact('title'));
    }
}

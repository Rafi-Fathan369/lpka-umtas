<?php

namespace App\Http\Controllers\Questionnaires;

use App\Actions\Questionnaires\SaveQuestionnaireAction;
use App\Actions\Questionnaires\UpdateQuestionnaireBuilderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Questionnaires\QuestionnaireBuilderRequest;
use App\Http\Requests\Questionnaires\SaveQuestionnaireRequest;
use App\Models\Question;
use App\Models\Questionnaire;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Questionnaires\QuestionnaireResultsQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class QuestionnaireManagementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Questionnaire::class);

        return view('questionnaires.manage.index', ['questionnaires' => Questionnaire::withCount(['questions', 'responses'])->latest('updated_at')->paginate(20)]);
    }

    public function create(): View
    {
        Gate::authorize('create', Questionnaire::class);

        return view('questionnaires.manage.form', ['questionnaire' => new Questionnaire(['access_type' => 'PUBLIC', 'is_active' => false])]);
    }

    public function edit(Questionnaire $questionnaire): View
    {
        Gate::authorize('update', $questionnaire);
        $questionnaire->load('questions.options')->loadCount('responses');

        return view('questionnaires.manage.form', compact('questionnaire'));
    }

    public function store(SaveQuestionnaireRequest $request, SaveQuestionnaireAction $action): RedirectResponse
    {
        $record = $action->execute(null, $this->actor($request), $request->validated());

        return to_route('questionnaires.edit', $record)->with('status', 'Kuesioner disimpan. Tambahkan pertanyaan sebelum mengaktifkan.');
    }

    public function update(SaveQuestionnaireRequest $request, Questionnaire $questionnaire, SaveQuestionnaireAction $action): RedirectResponse
    {
        $action->execute($questionnaire, $this->actor($request), $request->validated());

        return to_route('questionnaires.edit', $questionnaire)->with('status', 'Kuesioner berhasil disimpan.');
    }

    public function builder(QuestionnaireBuilderRequest $request, Questionnaire $questionnaire, UpdateQuestionnaireBuilderAction $action, ?Question $question = null, ?QuestionOption $option = null): RedirectResponse
    {
        $action->execute($questionnaire, $this->actor($request), $request->operation(), $request->validated(), $question, $option);

        return to_route('questionnaires.edit', $questionnaire)->with('status', 'Susunan pertanyaan berhasil disimpan.');
    }

    public function results(Request $request, Questionnaire $questionnaire, QuestionnaireResultsQuery $query): View
    {
        return view('questionnaires.manage.results', $query->execute($questionnaire, $this->actor($request)));
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

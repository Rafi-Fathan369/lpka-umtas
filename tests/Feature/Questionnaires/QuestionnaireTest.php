<?php

use App\Actions\Questionnaires\SubmitQuestionnaireResponseAction;
use App\Models\Answer;
use App\Models\Division;
use App\Models\Question;
use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Services\Questionnaires\QuestionnaireResultsQuery;
use Database\Seeders\DivisionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

function survey(array $attributes = []): Questionnaire
{
    return Questionnaire::create($attributes + ['title' => 'Evaluasi layanan mahasiswa', 'slug' => fake()->unique()->slug(), 'description' => 'Masukan untuk perbaikan layanan.', 'access_type' => 'PUBLIC', 'is_active' => true]);
}

function surveyQuestion(Questionnaire $survey, string $type = 'text', array $attributes = []): Question
{
    $question = $survey->questions()->create($attributes + ['question_text' => 'Pertanyaan '.$type, 'question_type' => $type, 'is_required' => true, 'sort_order' => $survey->questions()->count() + 1, 'rating_min' => $type === 'rating' ? 1 : null, 'rating_max' => $type === 'rating' ? 5 : null]);
    if ($question->hasChoices()) {
        $question->options()->create(['option_text' => 'Baik', 'sort_order' => 1]);
        $question->options()->create(['option_text' => 'Perlu perbaikan', 'sort_order' => 2]);
    }

    return $question->load('options');
}

function surveyAdmin(): User
{
    return User::factory()->create()->assignRole('super_admin');
}

function surveySettings(Questionnaire $survey, array $attributes = []): array
{
    return $attributes + ['title' => $survey->title, 'slug' => $survey->slug, 'description' => $survey->description, 'access_type' => $survey->access_type, 'is_active' => $survey->is_active, 'starts_at' => null, 'ends_at' => null];
}

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
    Cache::flush();
});

test('Super Admin creates a draft questionnaire and edits dates then activates a complete definition', function () {
    $admin = surveyAdmin();
    $this->actingAs($admin)->get(route('questionnaires.create'))->assertOk();
    $this->post(route('questionnaires.store'), ['title' => 'Survei layanan', 'slug' => 'survei-layanan', 'access_type' => 'PUBLIC', 'is_active' => false])->assertSessionHasNoErrors();
    $survey = Questionnaire::where('slug', 'survei-layanan')->firstOrFail();
    expect($survey->creator->is($admin))->toBeTrue();
    $this->post(route('questionnaires.questions.store', $survey), ['question_text' => 'Saran', 'question_type' => 'text', 'is_required' => true])->assertSessionHasNoErrors();
    $this->put(route('questionnaires.update', $survey), surveySettings($survey, ['is_active' => true, 'starts_at' => now()->subDay()->toDateTimeString(), 'ends_at' => now()->addDay()->toDateTimeString()]))->assertSessionHasNoErrors();
    expect($survey->fresh()->isAvailable())->toBeTrue();
    $this->get(route('questionnaires.index'))->assertOk()->assertSee('Survei layanan');
    $this->get(route('questionnaires.edit', $survey))->assertOk()->assertSee('Saran');
});

test('non-admin roles cannot manage questionnaires even with direct permission', function (string $role) {
    $survey = survey();
    $division = Division::firstOrFail();
    $user = User::factory()->create(['division_id' => $division->id])->assignRole($role)->givePermissionTo('manage-questionnaires');
    $this->actingAs($user)->get(route('questionnaires.index'))->assertForbidden();
    $this->post(route('questionnaires.store'), ['title' => 'Tidak sah'])->assertForbidden();
    $this->get(route('questionnaires.results', $survey))->assertForbidden();
})->with(['mahasiswa', 'kepala_bagian', 'kepala_lpka']);

test('guests cannot access questionnaire management or responses', function () {
    $survey = survey();
    $this->get(route('questionnaires.index'))->assertRedirect(route('login'));
    $this->get(route('questionnaires.results', $survey))->assertRedirect(route('login'));
    $this->post(route('questionnaires.questions.store', $survey), [])->assertRedirect(route('login'));
});

test('revoked questionnaire permission prevents administrative access', function () {
    $admin = surveyAdmin();
    $admin->roles->first()->revokePermissionTo('manage-questionnaires');
    $this->actingAs($admin)->get(route('questionnaires.index'))->assertForbidden();
});

test('builder persists all six question types and keeps rating configuration only for ratings', function (string $type) {
    $survey = survey(['is_active' => false]);
    $this->actingAs(surveyAdmin())->post(route('questionnaires.questions.store', $survey), ['question_text' => 'Pertanyaan '.$type, 'question_type' => $type, 'is_required' => true, 'rating_min' => 2, 'rating_max' => 7])->assertSessionHasNoErrors();
    $question = $survey->questions()->firstOrFail();
    expect($question->question_type)->toBe($type)->and($question->is_required)->toBeTrue()
        ->and($question->rating_min)->toBe($type === 'rating' ? 2 : null);
    $this->get(route('questionnaires.edit', $survey))->assertOk()->assertSee('Pertanyaan '.$type);
})->with(Question::TYPES);

test('builder adds edits removes and reorders options and questions through scoped routes', function () {
    $survey = survey(['is_active' => false]);
    $radio = surveyQuestion($survey, 'radio');
    $text = surveyQuestion($survey);
    $this->actingAs(surveyAdmin());
    $this->post(route('questionnaires.options.store', [$survey, $radio]), ['option_text' => 'Pilihan ketiga'])->assertSessionHasNoErrors();
    $third = $radio->options()->where('option_text', 'Pilihan ketiga')->firstOrFail();
    expect($third->question_id)->toBe($radio->id);
    $this->put(route('questionnaires.options.update', [$survey, $radio, $third]), ['option_text' => 'Pilihan diperbarui'])->assertSessionHasNoErrors();
    $ids = $radio->options()->pluck('id')->reverse()->values()->all();
    $this->put(route('questionnaires.options.reorder', [$survey, $radio]), ['ordered_ids' => $ids])->assertSessionHasNoErrors();
    expect($radio->options()->pluck('id')->all())->toBe($ids);
    $this->put(route('questionnaires.questions.reorder', $survey), ['ordered_ids' => [$text->id, $radio->id]])->assertSessionHasNoErrors();
    expect($survey->questions()->pluck('id')->all())->toBe([$text->id, $radio->id]);
    $this->put(route('questionnaires.questions.update', [$survey, $text]), ['question_text' => 'Teks diperbarui', 'question_type' => 'textarea', 'is_required' => false])->assertSessionHasNoErrors();
    expect($text->fresh()->question_type)->toBe('textarea');
    $this->delete(route('questionnaires.options.destroy', [$survey, $radio, $third]))->assertSessionHasNoErrors();
    expect($radio->options()->count())->toBe(2);
    $this->delete(route('questionnaires.questions.destroy', [$survey, $radio]))->assertSessionHasNoErrors();
    expect($survey->questions()->count())->toBe(1);
});

test('builder rejects cross-questionnaire children foreign options and incomplete reorder lists', function () {
    $first = survey(['is_active' => false]);
    $second = survey(['is_active' => false]);
    $a = surveyQuestion($first, 'radio');
    $b = surveyQuestion($second, 'radio');
    $this->actingAs(surveyAdmin());
    $this->put(route('questionnaires.questions.update', [$first, $b]), ['question_text' => 'X', 'question_type' => 'text', 'is_required' => true])->assertNotFound();
    $this->delete(route('questionnaires.options.destroy', [$first, $a, $b->options->first()]))->assertNotFound();
    $this->put(route('questionnaires.questions.reorder', $first), ['ordered_ids' => [$b->id]])->assertSessionHasErrors('ordered_ids');
    $this->put(route('questionnaires.options.reorder', [$first, $a]), ['ordered_ids' => [$a->options->first()->id]])->assertSessionHasErrors('ordered_ids');
    expect($first->questions()->first()->id)->toBe($a->id);
});

test('builder rejects unsupported types invalid ratings and client-controlled ownership or order', function () {
    $survey = survey(['is_active' => false]);
    $this->actingAs(surveyAdmin());
    $base = ['question_text' => 'Q', 'question_type' => 'text', 'is_required' => true];
    $this->post(route('questionnaires.questions.store', $survey), array_replace($base, ['question_type' => 'file']))->assertSessionHasErrors('question_type');
    $this->post(route('questionnaires.questions.store', $survey), array_replace($base, ['question_type' => 'rating', 'rating_min' => 7, 'rating_max' => 2]))->assertSessionHasErrors('rating_max');
    $this->post(route('questionnaires.questions.store', $survey), $base + ['sort_order' => 44, 'questionnaire_id' => $survey->id])->assertSessionHasErrors(['sort_order', 'questionnaire_id']);
    expect($survey->questions()->count())->toBe(0);
});

test('questionnaire settings validate slugs dates access and creator assignment', function () {
    $survey = survey(['is_active' => false]);
    $this->actingAs(surveyAdmin());
    $base = ['title' => 'Q', 'slug' => $survey->slug, 'access_type' => 'PUBLIC', 'is_active' => false];
    $this->post(route('questionnaires.store'), $base)->assertSessionHasErrors('slug');
    $this->put(route('questionnaires.update', $survey), array_replace($base, ['starts_at' => '2026-12-10', 'ends_at' => '2026-12-01']))->assertSessionHasErrors('ends_at');
    $this->put(route('questionnaires.update', $survey), array_replace($base, ['access_type' => 'PRIVATE']))->assertSessionHasErrors('access_type');
    $this->put(route('questionnaires.update', $survey), $base + ['created_by' => 999])->assertSessionHasErrors('created_by');
    $this->put(route('questionnaires.update', $survey), $base + ['ends_at' => now()->addMonth()->toDateTimeString()])->assertSessionHasNoErrors();
});

test('activation requires questions and complete choices', function () {
    $survey = survey(['is_active' => false]);
    $this->actingAs(surveyAdmin());
    $this->put(route('questionnaires.update', $survey), surveySettings($survey, ['is_active' => true]))->assertSessionHasErrors('is_active');
    $question = surveyQuestion($survey, 'radio');
    $question->options()->where('sort_order', 2)->delete();
    $this->put(route('questionnaires.update', $survey), surveySettings($survey, ['is_active' => true]))->assertSessionHasErrors('is_active');
    expect($survey->fresh()->is_active)->toBeFalse();
});

test('active questionnaires cannot change their question definitions', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    $this->actingAs(surveyAdmin())->delete(route('questionnaires.questions.destroy', [$survey, $question]))->assertSessionHasErrors('builder');
    expect($survey->questions()->count())->toBe(1);
});

test('definitions and access are retained after responses while dates and activation remain editable', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    app(SubmitQuestionnaireResponseAction::class)->execute($survey, null, ['answers' => [$question->id => 'Saran']]);
    $this->actingAs(surveyAdmin());
    $this->put(route('questionnaires.update', $survey), surveySettings($survey, ['is_active' => false]))->assertSessionHasNoErrors();
    $this->delete(route('questionnaires.questions.destroy', [$survey, $question]))->assertSessionHasErrors('builder');
    $this->put(route('questionnaires.update', $survey), surveySettings($survey, ['is_active' => false, 'access_type' => 'AUTHENTICATED']))->assertSessionHasErrors('access_type');
    $this->put(route('questionnaires.update', $survey), surveySettings($survey, ['title' => 'Judul baru', 'is_active' => false, 'ends_at' => now()->addDay()->toDateTimeString()]))->assertSessionHasNoErrors();
    expect($question->answers()->count())->toBe(1);
});

test('public listing and form are anonymous accessible with explicit labels and ordered questions', function () {
    $survey = survey();
    $later = surveyQuestion($survey, 'radio', ['sort_order' => 4, 'question_text' => 'Pertanyaan akhir']);
    $earlier = surveyQuestion($survey, 'select', ['sort_order' => 2, 'question_text' => 'Pertanyaan awal']);
    $rating = surveyQuestion($survey, 'rating', ['sort_order' => 5]);
    $this->get(route('public.questionnaires'))->assertOk()->assertSee($survey->title);
    $this->get(route('public.questionnaire', $survey->slug))->assertOk()->assertSeeInOrder(['Pertanyaan awal', 'Pertanyaan akhir'])
        ->assertSee('<fieldset', false)->assertSee('<legend', false)->assertSee('for="answer-'.$earlier->id.'"', false)
        ->assertSee('aria-describedby="answer-'.$later->id.'-error"', false)->assertSee('name="answers['.$rating->id.']"', false)
        ->assertDontSee('created_by')->assertDontSee('respondent_email&quot;:');
});

test('authenticated questionnaires require login for both form and submission', function () {
    $survey = survey(['access_type' => 'AUTHENTICATED']);
    $question = surveyQuestion($survey);
    $this->get(route('public.questionnaire', $survey->slug))->assertRedirect(route('login'));
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => 'A']])->assertRedirect(route('login'));
    expect($survey->responses()->count())->toBe(0);
    $user = User::factory()->create()->assignRole('mahasiswa');
    $this->actingAs($user)->get(route('public.questionnaire', $survey->slug))->assertOk()->assertDontSee('Identitas opsional');
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => 'A']])->assertSessionHasNoErrors();
    expect($survey->responses()->first()->user_id)->toBe($user->id);
});

test('unavailable questionnaires are hidden and reject direct form and submission', function (array $attributes) {
    $survey = survey($attributes);
    $question = surveyQuestion($survey);
    $this->get(route('public.questionnaires'))->assertOk()->assertDontSee($survey->title);
    $this->get(route('public.questionnaire', $survey->slug))->assertNotFound();
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => 'A']])->assertNotFound();
    expect($survey->responses()->count())->toBe(0);
})->with([
    'inactive' => [['is_active' => false]],
    'future' => [fn () => ['starts_at' => now()->addDay()]],
    'expired' => [fn () => ['ends_at' => now()->subDay()]],
]);

test('required answers are validated dynamically for every type', function (string $type) {
    $survey = survey();
    $question = surveyQuestion($survey, $type);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => []])->assertSessionHasErrors('answers.'.$question->id);
    expect($survey->responses()->count())->toBe(0);
})->with(Question::TYPES);

test('text textarea and rating answers persist with optional public identity and server time', function () {
    $survey = survey();
    $text = surveyQuestion($survey, 'text');
    $area = surveyQuestion($survey, 'textarea');
    $rating = surveyQuestion($survey, 'rating', ['rating_min' => 2, 'rating_max' => 7]);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['respondent_name' => 'Responden', 'respondent_email' => 'private@example.test', 'answers' => [$text->id => 'Singkat', $area->id => "Baris satu\nBaris dua", $rating->id => 6]])->assertRedirect(route('public.questionnaire-receipt'))->assertSessionHasNoErrors();
    $response = $survey->responses()->firstOrFail();
    expect($response->user_id)->toBeNull()->and($response->respondent_email)->toBe('private@example.test')->and($response->submitted_at)->not->toBeNull();
    expect($response->answers()->pluck('answer_text', 'question_id')->all())->toBe([$text->id => 'Singkat', $area->id => "Baris satu\nBaris dua", $rating->id => '6']);
    $this->get(route('public.questionnaire-receipt'))->assertOk()->assertSee('Jawaban berhasil dikirim')->assertDontSee('private@example.test')->assertDontSee('Singkat');
});

test('radio and select accept their configured option only', function (string $type) {
    $survey = survey();
    $question = surveyQuestion($survey, $type);
    $foreign = surveyQuestion(survey(), $type);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => $foreign->options->first()->id]])->assertSessionHasErrors('answers.'.$question->id);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => $question->options->first()->id]])->assertSessionHasNoErrors();
    expect(Answer::first()->option_id)->toBe($question->options->first()->id)->and(Answer::first()->answer_text)->toBeNull();
})->with(['radio', 'select']);

test('checkbox stores multiple relational answers and rejects duplicates or foreign options', function () {
    $survey = survey();
    $question = surveyQuestion($survey, 'checkbox');
    $foreign = surveyQuestion(survey(), 'checkbox');
    $ids = $question->options->modelKeys();
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => [$ids[0], $ids[0]]]])->assertSessionHasErrors();
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => [$ids[0], $foreign->options->first()->id]]])->assertSessionHasErrors();
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => $ids]])->assertSessionHasNoErrors();
    expect($survey->responses()->count())->toBe(1)->and(Answer::where('question_id', $question->id)->pluck('option_id')->all())->toBe($ids);
});

test('ratings reject nonintegers and values outside configured range', function (mixed $value) {
    $survey = survey();
    $question = surveyQuestion($survey, 'rating', ['rating_min' => 2, 'rating_max' => 7]);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => $value]])->assertSessionHasErrors('answers.'.$question->id);
    expect($survey->responses()->count())->toBe(0);
})->with([1, 8, '3.5', 'excellent']);

test('foreign question keys and unauthorized response metadata are rejected', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    $foreign = surveyQuestion(survey());
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => 'A', $foreign->id => 'Secret']])->assertSessionHasErrors('answers');
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => 'A'], 'user_id' => 1, 'submitted_at' => '2000-01-01', 'response_id' => 1])->assertSessionHasErrors(['user_id', 'submitted_at', 'response_id']);
    expect(QuestionnaireResponse::count())->toBe(0);
});

test('optional questions allow unanswered responses without artificial empty answers', function () {
    $survey = survey();
    surveyQuestion($survey, 'checkbox', ['is_required' => false]);
    surveyQuestion($survey, 'textarea', ['is_required' => false]);
    $this->post(route('public.questionnaire-submit', $survey->slug), [])->assertSessionHasNoErrors();
    expect($survey->responses()->count())->toBe(1)->and(Answer::count())->toBe(0);
});

test('required text rejects whitespace and overlong input', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => '   ']])->assertSessionHasErrors('answers.'.$question->id);
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => str_repeat('a', 1001)]])->assertSessionHasErrors('answers.'.$question->id);
});

test('response transaction rolls back the response and prior answers when an answer write fails', function () {
    $survey = survey();
    $a = surveyQuestion($survey);
    $b = surveyQuestion($survey);
    $writes = 0;
    Event::listen('eloquent.creating: '.Answer::class, function () use (&$writes) {
        if (++$writes === 2) {
            throw new RuntimeException('Simulated answer persistence failure.');
        }
    });
    try {
        expect(fn () => app(SubmitQuestionnaireResponseAction::class)->execute($survey, null, ['answers' => [$a->id => 'First', $b->id => 'Second']]))->toThrow(RuntimeException::class);
    } finally {
        Event::forget('eloquent.creating: '.Answer::class);
    }
    expect(QuestionnaireResponse::count())->toBe(0)->and(Answer::count())->toBe(0);
});

test('response action reloads availability instead of trusting a stale questionnaire model', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    Questionnaire::whereKey($survey->id)->update(['is_active' => false]);
    expect(fn () => app(SubmitQuestionnaireResponseAction::class)->execute($survey, null, ['answers' => [$question->id => 'A']]))->toThrow(AuthorizationException::class);
    expect(QuestionnaireResponse::count())->toBe(0);
});

test('database prevents foreign option association and duplicate checkbox selections', function () {
    $survey = survey();
    $question = surveyQuestion($survey, 'checkbox');
    $foreign = surveyQuestion(survey(), 'checkbox');
    $response = app(SubmitQuestionnaireResponseAction::class)->execute($survey, null, ['answers' => [$question->id => [$question->options->first()->id]]]);
    $base = ['response_id' => $response->id, 'question_id' => $question->id, 'created_at' => now(), 'updated_at' => now()];
    expect(fn () => DB::transaction(fn () => DB::table('answers')->insert($base + ['option_id' => $foreign->options->first()->id])))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('answers')->insert($base + ['option_id' => $question->options->first()->id])))->toThrow(QueryException::class);
});

test('Super Admin results show counts rating distribution averages texts and timestamps', function () {
    $survey = survey();
    $choice = surveyQuestion($survey, 'checkbox');
    $rating = surveyQuestion($survey, 'rating');
    $text = surveyQuestion($survey);
    $action = app(SubmitQuestionnaireResponseAction::class);
    foreach ([2, 4] as $value) {
        $action->execute($survey, null, ['respondent_email' => 'private@example.test', 'answers' => [$choice->id => $choice->options->modelKeys(), $rating->id => $value, $text->id => 'Masukan pribadi']]);
    }
    $admin = surveyAdmin();
    $data = app(QuestionnaireResultsQuery::class)->execute($survey, $admin);
    expect($data['total'])->toBe(2)->and($data['choiceCounts']->get($choice->id)->pluck('total')->all())->toBe([2, 2]);
    $this->actingAs($admin)->get(route('questionnaires.results', $survey))->assertOk()->assertSee('Total respons:')
        ->assertSee('3,00')->assertSee('Masukan pribadi')->assertSee('private@example.test')->assertSee(now()->format('d/m/Y'))
        ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get(route('questionnaires.edit', $survey))->assertOk()->assertDontSee('Tambah pertanyaan');
});

test('public pages never expose private responses email account IDs or results', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    $action = app(SubmitQuestionnaireResponseAction::class);
    $action->execute($survey, null, ['respondent_email' => 'secretperson@example.test', 'answers' => [$question->id => 'RAHASIA JAWABAN']]);
    foreach (['public.questionnaires', 'public.questionnaire'] as $route) {
        $args = $route === 'public.questionnaire' ? $survey->slug : [];
        $this->get(route($route, $args))->assertOk()->assertDontSee('secretperson@example.test')->assertDontSee('RAHASIA JAWABAN')->assertDontSee('user_id')->assertDontSee('Total respons');
    }
    expect(Gate::forUser(null)->allows('viewResults', $survey))->toBeFalse();
});

test('submitted answers and responses cannot be edited or deleted through models', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    $response = app(SubmitQuestionnaireResponseAction::class)->execute($survey, null, ['answers' => [$question->id => 'A']]);
    expect(fn () => $response->update(['respondent_name' => 'Changed']))->toThrow(LogicException::class);
    expect(fn () => $response->delete())->toThrow(LogicException::class);
    $answer = $response->answers()->first();
    expect(fn () => $answer->update(['answer_text' => 'Changed']))->toThrow(LogicException::class);
    expect(fn () => $answer->delete())->toThrow(LogicException::class);
});

test('public response rate limit counts failed attempts as well as valid submissions', function () {
    $survey = survey();
    $question = surveyQuestion($survey);
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => []])->assertSessionHasErrors('answers.'.$question->id);
    }
    $this->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => 'A']])->assertStatus(429);
});

test('malformed choice input can be redisplayed safely with associated validation messages', function () {
    $survey = survey();
    $question = surveyQuestion($survey, 'radio');
    $url = route('public.questionnaire', $survey->slug);
    $this->followingRedirects()->from($url)->post(route('public.questionnaire-submit', $survey->slug), ['answers' => [$question->id => ['not-an-option']]])
        ->assertOk()->assertSee('aria-invalid="true"', false)->assertSee('Pilih nilai yang tersedia.');
});

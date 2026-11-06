<?php

namespace App\Http\Controllers\Ai;

use App\DTOs\Ai\AiResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AiAchievementContextRequest;
use App\Http\Requests\Ai\AiAchievementRequest;
use App\Models\User;
use App\Services\Achievements\AchievementQuery;
use App\Services\Ai\AchievementAnalysis;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class AchievementAiController extends Controller
{
    public function panel(AiAchievementContextRequest $request, AchievementQuery $query): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return view('ai.achievement-panel', ['filters' => $request->validated(), 'totals' => $query->statistics($actor, $request->validated())['totals']]);
    }

    public function page(AiAchievementContextRequest $request, AchievementQuery $query): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return view('ai.achievement-result', ['filters' => $request->validated(), 'totals' => $query->statistics($actor, $request->validated())['totals']]);
    }

    public function answer(AiAchievementRequest $request, AchievementAnalysis $analysis): JsonResponse|View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $result = $analysis->answer($actor, $request->string('question')->toString(), $request->validated());

        return $request->expectsJson()
            ? response()->json(['status' => $result->status, 'text' => $result->text, 'sources' => $result->sources, 'suggestions' => $result->suggestions, 'notice' => AiResult::NOTICE])
            : view('ai.achievement-result', ['result' => $result, 'filters' => $request->safe()->except(['question', 'feature'])]);
    }
}

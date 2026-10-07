<?php

namespace App\Actions\Questionnaires;

use App\Models\Question;
use App\Models\Questionnaire;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class UpdateQuestionnaireBuilderAction
{
    /** @param array<string, mixed> $data */
    public function execute(Questionnaire $questionnaire, User $actor, string $operation, array $data = [], ?Question $question = null, ?QuestionOption $option = null): void
    {
        DB::transaction(function () use ($questionnaire, $actor, $operation, $data, $question, $option): void {
            $locked = Questionnaire::whereKey($questionnaire->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $locked);
            if ($locked->is_active || $locked->responses()->exists()) {
                throw ValidationException::withMessages(['builder' => 'Pertanyaan hanya dapat diubah pada kuesioner nonaktif yang belum memiliki respons.']);
            }
            $record = $question === null ? null : $locked->questions()->whereKey($question->id)->firstOrFail();
            $choice = $option === null ? null : $record?->options()->whereKey($option->id)->firstOrFail();
            if (in_array($operation, ['add-question', 'update-question'], true)) {
                $record ??= new Question;
                $record->fill(array_intersect_key($data, array_flip(['question_text', 'question_type', 'is_required', 'rating_min', 'rating_max'])));
                if ($record->question_type !== 'rating') {
                    $record->rating_min = null;
                    $record->rating_max = null;
                }
                if (! $record->exists) {
                    $record->questionnaire()->associate($locked);
                    $record->sort_order = (int) $locked->questions()->max('sort_order') + 1;
                } elseif (! $record->hasChoices()) {
                    $record->options()->delete();
                }
                $record->save();
            } elseif ($operation === 'delete-question') {
                abort_unless($record !== null, 404);
                $record->options()->delete();
                $record->delete();
            } elseif (in_array($operation, ['add-option', 'update-option', 'delete-option'], true)) {
                abort_unless($record !== null && $record->hasChoices(), 422, 'Pertanyaan ini tidak menggunakan pilihan.');
                if ($operation === 'delete-option') {
                    abort_unless($choice !== null, 404);
                    $choice->delete();
                } else {
                    $choice ??= new QuestionOption;
                    $choice->option_text = $data['option_text'];
                    if (! $choice->exists) {
                        $choice->question()->associate($record);
                        $choice->sort_order = (int) $record->options()->max('sort_order') + 1;
                    }
                    $choice->save();
                }
            } elseif ($operation === 'reorder-questions') {
                $this->reorder($locked->questions()->get(), $data['ordered_ids']);
            } elseif ($operation === 'reorder-options') {
                abort_unless($record !== null, 404);
                $this->reorder($record->options()->get(), $data['ordered_ids']);
            } else {
                abort(404);
            }
            app(AuditRecorder::class)->record('QUESTIONNAIRE_BUILDER_UPDATED', $actor, $locked, metadata: ['operation' => $operation]);
            DB::afterCommit(fn () => Log::notice('QUESTIONNAIRE_BUILDER_UPDATED', ['actor_id' => $actor->id, 'subject_id' => $locked->id, 'operation' => $operation]));
        });
    }

    /** @param Collection<int, Question>|Collection<int, QuestionOption> $records
     * @param  list<int|string>  $ids
     */
    private function reorder(Collection $records, array $ids): void
    {
        $ids = array_map(intval(...), $ids);
        $expected = $records->modelKeys();
        $sorted = $ids;
        sort($sorted);
        sort($expected);
        if ($sorted !== $expected) {
            throw ValidationException::withMessages(['ordered_ids' => 'Kirim seluruh ID milik daftar ini, masing-masing satu kali.']);
        }
        $offset = (int) $records->max('sort_order') + count($ids) + 1;
        foreach ($records as $index => $record) {
            $record->sort_order = $offset + $index;
            $record->save();
        }
        $positions = array_flip($ids);
        foreach ($records as $record) {
            $record->sort_order = $positions[$record->getKey()] + 1;
            $record->save();
        }
    }
}

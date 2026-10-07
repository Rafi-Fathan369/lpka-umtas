<?php

namespace App\Actions\Questionnaires;

use App\Models\Questionnaire;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SaveQuestionnaireAction
{
    /** @param array<string, mixed> $data */
    public function execute(?Questionnaire $questionnaire, User $actor, array $data): Questionnaire
    {
        return DB::transaction(function () use ($questionnaire, $actor, $data): Questionnaire {
            $record = $questionnaire === null ? new Questionnaire : Questionnaire::whereKey($questionnaire->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize($record->exists ? 'update' : 'create', $record->exists ? $record : Questionnaire::class);
            if ($record->exists && $record->responses()->exists() && $record->access_type !== $data['access_type']) {
                throw ValidationException::withMessages(['access_type' => 'Akses tidak dapat diubah setelah ada respons.']);
            }
            if ($data['is_active']) {
                $record->load('questions.options');
                if (! $record->exists || $record->questions->isEmpty() || $record->questions->contains(fn ($question) => $question->hasChoices() && $question->options->count() < 2)) {
                    throw ValidationException::withMessages(['is_active' => 'Tambahkan pertanyaan dan minimal dua pilihan untuk setiap pertanyaan pilihan sebelum mengaktifkan.']);
                }
            }
            $record->fill(array_intersect_key($data, array_flip(['title', 'slug', 'description', 'access_type', 'starts_at', 'ends_at', 'is_active'])));
            if (! $record->exists) {
                $record->creator()->associate($actor);
            }
            $record->save();
            app(AuditRecorder::class)->record('QUESTIONNAIRE_SAVED', $actor, $record, metadata: ['is_active' => $record->is_active]);
            DB::afterCommit(fn () => Log::notice('QUESTIONNAIRE_SAVED', ['actor_id' => $actor->id, 'subject_id' => $record->id]));

            return $record;
        });
    }
}

<?php

namespace App\Services\Achievements;

use App\Actions\Achievements\TransitionAchievementAction;
use App\Models\Achievement;
use App\Models\AchievementScore;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AchievementStudentIdentity
{
    /** Called only after an authorized administrator saves the student's NIM. */
    public function confirm(User $actor, User $student): void
    {
        Gate::forUser($actor)->authorize('masters', Achievement::class);
        if (! $student->hasRole('mahasiswa') || $student->roles()->count() !== 1 || blank($student->nim)) {
            return;
        }
        $nim = AchievementInput::nim($student->nim);
        if (DB::table('achievement_student_identities')->where('nim', $nim)->where('user_id', '!=', $student->id)->exists()) {
            throw ValidationException::withMessages(['nim' => 'NIM telah dikonfirmasi untuk akun lain. Periksa identitas mahasiswa.']);
        }
        DB::table('achievement_student_identities')->updateOrInsert(['user_id' => $student->id], ['nim' => $nim, 'confirmed_by' => $actor->id, 'confirmed_at' => now()]);
        app(AuditRecorder::class)->record('ACHIEVEMENT_NIM_CONFIRMED', $actor, $student);
        $this->link($student);
    }

    /** Self-reported profile NIMs never create identity confirmations. */
    public function link(User $student): void
    {
        if (app(AchievementAccess::class)->role($student) !== 'student') {
            return;
        }
        DB::transaction(function () use ($student): void {
            $student = User::lockForUpdate()->findOrFail($student->id);
            $identity = DB::table('achievement_student_identities')->where('user_id', $student->id)->where('nim', AchievementInput::nim($student->nim ?? ''))->first();
            $actor = $identity ? User::whereKey($identity->confirmed_by)->first() : null;
            if (! $actor || app(AchievementAccess::class)->role($student) !== 'student') {
                return;
            }
            app(AchievementScoring::class)->lock();
            foreach (Achievement::where('survey_imported', true)->whereHas('participants', fn ($q) => $q->where('nim', $identity->nim)->whereNull('user_id'))->orderBy('id')->lockForUpdate()->get() as $record) {
                if ($record->participants()->where('user_id', $student->id)->exists()) {
                    continue;
                }
                app(TransitionAchievementAction::class)->history($record, $actor, 'BEFORE_LINK', 'Penautan berdasarkan NIM yang dikonfirmasi admin.');
                $record->participants()->where('nim', $identity->nim)->whereNull('user_id')->update(['user_id' => $student->id]);
                $priorRevision = $record->revision;
                $record->newQuery()->whereKey($record->id)->update(['revision' => $record->revision + 1, 'updated_by' => $actor->id, 'updated_at' => now()]);
                $record->refresh();
                // Identity linkage must preserve approved amounts, including a
                // closed period. Append snapshots; never rewrite or recalculate
                // the institutional policy or historical score rows.
                if ($record->status === 'VERIFIED') {
                    $links = $record->participants()->pluck('user_id', 'nim');
                    foreach (AchievementScore::where('achievement_id', $record->id)->where('revision', $priorRevision)->get() as $score) {
                        $score->replicate()->forceFill(['revision' => $record->revision, 'user_id' => $links->get($score->getAttribute('participant_nim')), 'created_at' => now()])->save();
                    }
                }
                app(TransitionAchievementAction::class)->history($record->refresh(), $actor, 'LINK', 'Akun mahasiswa ditautkan berdasarkan konfirmasi NIM; status verifikasi tidak berubah.');
            }
        });
    }
}

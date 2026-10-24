<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementSettingHistory;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** A single user-facing save, backed by the existing immutable policy/score history. */
class LeaderboardSettings
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        $rules = ['academic_year_id' => ['nullable', 'integer', Rule::exists('achievement_academic_years', 'id')],
            'year_name' => ['nullable', 'string', 'max:100'], 'state_token' => ['required', 'string', 'size:64'],
            'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'effective_on' => ['required', 'date_format:Y-m-d'], 'group_method' => ['required', Rule::in(['FULL', 'SPLIT'])],
            'student_publication' => ['required', 'boolean'], 'public_publication' => ['required', 'boolean'],
            'approval_confirmed' => ['sometimes', 'boolean'], 'show_public_identity' => ['sometimes', 'boolean'], 'public_identity_approved' => ['sometimes', 'boolean']];
        foreach (array_keys(AchievementScoring::RANKS) as $rank) {
            foreach (array_keys(AchievementScoring::LEVELS) as $level) {
                $rules['rules.'.$rank.'.'.$level] = ['required', 'integer', 'min:0', 'max:1000000'];
            }
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function form(User $actor, ?int $yearId = null, bool $new = false): array
    {
        Gate::forUser($actor)->authorize('masters', Achievement::class);
        $period = $new ? null : ($yearId ? AchievementAcademicYear::findOrFail($yearId) : AchievementAcademicYear::where('is_active', true)->first());
        $policy = $period->policy ?? AchievementPointPolicy::where('status', 'DRAFT')->latest('version')->first()
            ?? AchievementPointPolicy::where('status', 'ACTIVE')->latest('version')->first();
        $matrix = $policy ? $policy->rules()->get()->groupBy('rank_code')->map(fn ($rules) => $rules->pluck('points', 'level_code')->all())->all() : app(AchievementScoring::class)->proposedRules();

        return ['period' => $period, 'policy' => $policy, 'matrix' => $matrix, 'token' => $this->token($period, $policy),
            'approved' => $policy?->status === 'ACTIVE', 'effective' => $policy?->effective_on->format('Y-m-d') ?? $period?->starts_on->format('Y-m-d')];
    }

    /** @param array<string, mixed> $input */
    public function save(User $actor, array $input): AchievementAcademicYear
    {
        return DB::transaction(function () use ($actor, $input): AchievementAcademicYear {
            $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('masters', Achievement::class);
            $scoring = app(AchievementScoring::class);
            $scoring->lock();
            $data = Validator::make($input, self::rules())->validate();
            $state = $this->form($actor, empty($data['academic_year_id']) ? null : (int) $data['academic_year_id'], empty($data['academic_year_id']));
            if (! hash_equals($state['token'], $data['state_token'])) {
                throw ValidationException::withMessages(['state_token' => 'Pengaturan sudah berubah. Muat ulang halaman sebelum menyimpan.']);
            }
            $period = $state['period'];
            $policy = $state['policy'];
            $before = $period?->getAttributes();
            $identityMode = array_key_exists('show_public_identity', $data)
                ? ($data['show_public_identity'] ? 'NAME' : 'ALIAS') : ($period->public_identity_mode ?? 'ALIAS');
            if ($identityMode === 'NAME' && $period?->public_identity_mode !== 'NAME') {
                Validator::make($input, ['public_identity_approved' => ['required', 'accepted']], [
                    'public_identity_approved.required' => 'Konfirmasikan izin institusi untuk publikasi nama dan program studi.',
                    'public_identity_approved.accepted' => 'Konfirmasikan izin institusi untuk publikasi nama dan program studi.',
                ])->validate();
            }
            $dateChanged = $period && ($period->starts_on->format('Y-m-d') !== $data['starts_on'] || $period->ends_on->format('Y-m-d') !== $data['ends_on']);
            if (AchievementAcademicYear::whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->when($period, fn ($q) => $q->whereKeyNot($period->id))->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Tanggal bertabrakan dengan tahun ajaran lain.']);
            }
            if ($dateChanged && Achievement::withTrashed()->where('academic_year_id', $period->id)->where(function ($q) use ($data): void {
                $q->whereRaw('COALESCE(activity_date, certificate_date) IS NULL')->orWhereRaw('DATE(COALESCE(activity_date, certificate_date)) NOT BETWEEN ? AND ?', [$data['starts_on'], $data['ends_on']]);
            })->exists()) {
                throw ValidationException::withMessages(['ends_on' => 'Rentang baru mengeluarkan prestasi yang sudah tercatat. Periksa tanggal tanpa memindahkan data historis.']);
            }
            $matrix = [];
            foreach (array_keys(AchievementScoring::RANKS) as $rank) {
                foreach (array_keys(AchievementScoring::LEVELS) as $level) {
                    $matrix[$rank][$level] = (int) $data['rules'][$rank][$level];
                }
            }
            $policyChanged = ! $policy || $policy->effective_on->format('Y-m-d') !== $data['effective_on'] || $policy->group_method !== $data['group_method'] || $matrix != $state['matrix'];
            if ((! $state['approved'] || $policyChanged || ($dateChanged && $period->policy_id)) && ! ($data['approval_confirmed'] ?? false)) {
                throw ValidationException::withMessages(['approval_confirmed' => $state['approved'] ? 'Perubahan ini akan memperbarui poin dan leaderboard. Lanjutkan?' : 'Pastikan aturan poin ini sudah disetujui LPKA sebelum diterapkan.']);
            }
            if (! $period) {
                Validator::make($data, ['year_name' => ['required', 'string', 'max:100', Rule::unique('achievement_academic_years', 'name')]])->validate();
                $period = AchievementAcademicYear::create(['name' => $data['year_name'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'is_active' => false, 'public_publication' => false, 'updated_by' => $actor->id])->refresh();
            } elseif ($dateChanged) {
                $period->newQuery()->whereKey($period->id)->update(['starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'updated_by' => $actor->id, 'updated_at' => now()]);
                $period->refresh();
            }
            $engine = app(AchievementSettings::class);
            $auditInput = ['reason' => 'Pengaturan leaderboard disimpan melalui form terpadu.', 'confirmed' => 1];
            if (! $state['approved'] || $policyChanged) {
                $policy = $engine->execute($actor, 'policy', [...$auditInput,
                    ...($policy?->status === 'DRAFT' ? ['id' => $policy->id, 'revision' => $policy->revision] : []),
                    'name' => $policy->name ?? 'Poin internal LPKA', 'effective_on' => $data['effective_on'], 'group_method' => $data['group_method'], 'rules' => $matrix]);
                $policy = $engine->execute($actor, 'activate', [...$auditInput, 'id' => $policy->getKey(), 'revision' => $policy->getAttribute('revision'),
                    ...($period->policy_id === null ? ['period_id' => $period->id, 'period_revision' => $period->revision, 'impact_confirmed' => 1] : [])]);
                $period->refresh();
            }
            if ((int) $period->policy_id !== (int) $policy->id) {
                $period = $engine->execute($actor, 'recalculate', [...$auditInput, 'id' => $period->id, 'revision' => $period->revision, 'policy_id' => $policy->id]);
            } else {
                $scoring->fillPeriod($period);
            }
            foreach (AchievementAcademicYear::where('is_active', true)->whereKeyNot($period->id)->lockForUpdate()->get() as $previous) {
                $previous->newQuery()->whereKey($previous->id)->update(['is_active' => false, 'revision' => $previous->revision + 1, 'updated_by' => $actor->id, 'updated_at' => now()]);
                $this->history($actor, $previous->refresh(), 'YEAR_DESELECTED', null);
            }
            $period->newQuery()->whereKey($period->id)->update(['is_active' => true, 'student_publication' => (bool) $data['student_publication'], 'public_publication' => (bool) $data['public_publication'], 'public_identity_mode' => $identityMode, 'revision' => $period->revision + 1, 'updated_by' => $actor->id, 'updated_at' => now()]);
            $this->history($actor, $period->refresh(), 'LEADERBOARD_SAVED', $before);

            return $period;
        }, 3);
    }

    private function token(?AchievementAcademicYear $period, ?AchievementPointPolicy $policy): string
    {
        $active = AchievementAcademicYear::where('is_active', true)->first();

        return hash_hmac('sha256', implode(':', [$period?->id, $period?->revision, $policy?->id, $policy?->revision, $active?->id, $active?->revision]), (string) config('app.key'));
    }

    /** @param array<string, mixed>|null $before */
    private function history(User $actor, AchievementAcademicYear $period, string $event, ?array $before): void
    {
        AchievementSettingHistory::create(['actor_id' => $actor->id, 'subject_type' => 'ACADEMIC_YEAR', 'subject_id' => $period->id, 'event' => $event,
            'reason' => 'Pengaturan leaderboard diperbarui oleh Super Admin.', 'snapshot' => ['before' => $before, 'after' => $period->getAttributes()], 'created_at' => now()]);
        app(AuditRecorder::class)->record('ACHIEVEMENT_CHANGED', $actor, $period, metadata: ['version' => $period->revision]);
    }
}

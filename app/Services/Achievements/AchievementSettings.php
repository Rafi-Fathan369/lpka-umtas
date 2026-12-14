<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementSettingHistory;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AchievementSettings
{
    /** @param array<string, mixed> $input */
    public function execute(User $actor, string $operation, array $input): Model
    {
        return DB::transaction(function () use ($actor, $operation, $input): Model {
            $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('masters', Achievement::class);
            $scoring = app(AchievementScoring::class);
            $scoring->lock();
            $data = Validator::make($input, ['reason' => ['required', 'string', 'max:2000'], 'confirmed' => ['required', 'accepted']])->validate();
            $result = match ($operation) {
                'policy' => $this->policy($actor, $input),
                'activate' => $this->activate($actor, $input),
                'period' => $this->period($actor, $input),
                'recalculate' => $this->recalculate($actor, $input),
                'publication' => $this->publication($actor, $input),
                default => abort(404),
            };
            $snapshot = $result->getAttributes();
            if ($result instanceof AchievementPointPolicy) {
                $snapshot['rules'] = $result->rules()->get(['level_code', 'rank_code', 'points'])->toArray();
            }
            AchievementSettingHistory::create(['actor_id' => $actor->id, 'subject_type' => $result instanceof AchievementPointPolicy ? 'POLICY' : 'ACADEMIC_YEAR',
                'subject_id' => $result->id, 'event' => strtoupper($operation), 'reason' => $data['reason'], 'snapshot' => $snapshot, 'created_at' => now()]);
            app(AuditRecorder::class)->record('ACHIEVEMENT_CHANGED', $actor, $result, metadata: ['version' => (int) $result->getAttribute('revision')]);

            return $result;
        }, 3);
    }

    /** @param array<string, mixed> $input */
    private function policy(User $actor, array $input): AchievementPointPolicy
    {
        $data = Validator::make($input, ['id' => ['nullable', 'integer'], 'revision' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:160'],
            'effective_on' => ['required', 'date_format:Y-m-d'], 'group_method' => ['nullable', Rule::in(['FULL', 'SPLIT'])], 'rules' => ['required', 'array']])->validate();
        $rules = [];
        foreach (array_keys(AchievementScoring::RANKS) as $rank) {
            foreach (array_keys(AchievementScoring::LEVELS) as $level) {
                $rules['rules.'.$rank.'.'.$level] = ['required', 'integer', 'min:0', 'max:1000000'];
            }
        }
        Validator::make($input, $rules)->validate();
        $policy = empty($data['id']) ? new AchievementPointPolicy : AchievementPointPolicy::whereKey($data['id'])->lockForUpdate()->firstOrFail();
        if ($policy->exists) {
            $this->revision($policy, $data);
            abort_unless($policy->getAttribute('status') === 'DRAFT', 422, 'Kebijakan aktif tidak dapat ditulis ulang. Buat versi baru.');
            $policy->newQuery()->whereKey($policy->id)->update(['name' => $data['name'], 'effective_on' => $data['effective_on'], 'group_method' => $data['group_method'] ?? null, 'revision' => $policy->getAttribute('revision') + 1, 'updated_at' => now()]);
        } else {
            $policy = AchievementPointPolicy::create(['name' => $data['name'], 'effective_on' => $data['effective_on'], 'group_method' => $data['group_method'] ?? null,
                'version' => (int) AchievementPointPolicy::max('version') + 1, 'created_by' => $actor->id, 'status' => 'DRAFT']);
        }
        foreach (array_keys(AchievementScoring::RANKS) as $rank) {
            foreach (array_keys(AchievementScoring::LEVELS) as $level) {
                $policy->rules()->upsert([['policy_id' => $policy->id, 'rank_code' => $rank, 'level_code' => $level, 'points' => (int) $input['rules'][$rank][$level]]], ['policy_id', 'rank_code', 'level_code'], ['points']);
            }
        }

        return $policy->refresh();
    }

    /** @param array<string, mixed> $input */
    private function activate(User $actor, array $input): AchievementPointPolicy
    {
        $data = Validator::make($input, ['id' => ['required', 'integer'], 'revision' => ['required', 'integer']])->validate();
        $policy = AchievementPointPolicy::whereKey($data['id'])->lockForUpdate()->firstOrFail();
        $this->revision($policy, $data);
        Validator::make($policy->getAttributes(), ['effective_on' => ['required', 'date'], 'group_method' => ['required', Rule::in(['FULL', 'SPLIT'])]])->validate();
        abort_unless($policy->getAttribute('status') === 'DRAFT' && $policy->rules()->count() === 32, 422);
        if (AchievementPointPolicy::where('status', 'ACTIVE')->doesntExist() && AchievementAcademicYear::whereNull('policy_id')->exists()) {
            Validator::make($input, ['period_id' => ['required', 'integer'], 'period_revision' => ['required', 'integer'], 'impact_confirmed' => ['required', 'accepted']])->validate();
        }
        $period = null;
        if (! empty($input['period_id'])) {
            Validator::make($input, ['period_id' => ['required', 'integer'], 'period_revision' => ['required', 'integer'], 'impact_confirmed' => ['required', 'accepted']])->validate();
            $period = AchievementAcademicYear::whereKey($input['period_id'])->lockForUpdate()->firstOrFail();
            $this->revision($period, ['revision' => $input['period_revision']]);
            if ($period->policy_id !== null || DB::table('achievement_scores')->where('academic_year_id', $period->id)->exists()) {
                throw ValidationException::withMessages(['period_id' => 'Periode sudah memiliki kebijakan. Gunakan hitung ulang historis setelah preview.']);
            }
        }
        $policy->newQuery()->whereKey($policy->id)->update(['status' => 'ACTIVE', 'activated_by' => $actor->id, 'activated_at' => now(), 'revision' => $policy->getAttribute('revision') + 1, 'updated_at' => now()]);
        if ($period) {
            $period->newQuery()->whereKey($period->id)->update(['policy_id' => $policy->id, 'revision' => $period->revision + 1, 'updated_by' => $actor->id, 'updated_at' => now()]);
            $period->refresh();
            app(AchievementScoring::class)->fillPeriod($period);
            AchievementSettingHistory::create(['actor_id' => $actor->id, 'subject_type' => 'ACADEMIC_YEAR', 'subject_id' => $period->id, 'event' => 'FIRST_POLICY_BOUND', 'reason' => $input['reason'], 'snapshot' => $period->getAttributes(), 'created_at' => now()]);
        }

        return $policy->refresh();
    }

    /** @param array<string, mixed> $input */
    private function period(User $actor, array $input): AchievementAcademicYear
    {
        $data = Validator::make($input, ['id' => ['nullable', 'integer'], 'revision' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'is_active' => ['required', 'boolean'], 'is_closed' => ['required', 'boolean'], 'student_publication' => ['required', 'boolean'],
            'identity_mode' => ['required', Rule::in(['ALIAS', 'NAME'])], 'public_identity_mode' => ['sometimes', 'required', Rule::in(['ALIAS', 'NAME'])], 'policy_id' => ['nullable', 'integer', Rule::exists('achievement_point_policies', 'id')->where('status', 'ACTIVE')]])->validate();
        $period = empty($data['id']) ? new AchievementAcademicYear : AchievementAcademicYear::whereKey($data['id'])->lockForUpdate()->firstOrFail();
        $firstPolicy = $period->policy_id === null && ! empty($data['policy_id']);
        if (($data['public_identity_mode'] ?? null) === 'NAME' && $period->getAttribute('public_identity_mode') !== 'NAME') {
            Validator::make($input, ['public_identity_approved' => ['required', 'accepted']], ['public_identity_approved.accepted' => 'Konfirmasikan dasar persetujuan publikasi nama dan program studi pada website publik.'])->validate();
        }
        if ($period->exists) {
            $this->revision($period, $data);
            if (($period->starts_on->format('Y-m-d') !== $data['starts_on'] || $period->ends_on->format('Y-m-d') !== $data['ends_on'])
                && Achievement::withTrashed()->where('academic_year_id', $period->id)->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Rentang sudah dipakai prestasi. Pertahankan periode historis.']);
            }
            if ((int) ($data['policy_id'] ?? 0) !== (int) $period->policy_id && DB::table('achievement_scores')->where('academic_year_id', $period->id)->exists()) {
                throw ValidationException::withMessages(['policy_id' => 'Ganti kebijakan melalui Hitung Ulang dengan preview dan alasan.']);
            }
        }
        if (AchievementAcademicYear::whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->when($period->exists, fn ($q) => $q->whereKeyNot($period->id))->exists()) {
            throw ValidationException::withMessages(['starts_on' => 'Rentang tahun ajaran bertabrakan dengan periode lain.']);
        }
        if (AchievementAcademicYear::where('name', $data['name'])->when($period->exists, fn ($q) => $q->whereKeyNot($period->id))->exists()) {
            throw ValidationException::withMessages(['name' => 'Nama tahun ajaran sudah digunakan.']);
        }
        if ($data['student_publication'] && empty($data['policy_id'])) {
            throw ValidationException::withMessages(['student_publication' => 'Pilih kebijakan aktif sebelum publikasi leaderboard.']);
        }
        if ($data['is_active'] && AchievementAcademicYear::where('is_active', true)->when($period->exists, fn ($q) => $q->whereKeyNot($period->id))->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Nonaktifkan periode aktif sebelumnya terlebih dahulu.']);
        }
        unset($data['id'], $data['revision']);
        $data['updated_by'] = $actor->id;
        if ($period->exists) {
            $period->newQuery()->whereKey($period->id)->update([...$data, 'revision' => $period->getAttribute('revision') + 1, 'updated_at' => now()]);
        } else {
            $period = AchievementAcademicYear::create($data);
        }

        $period->refresh();
        if ($firstPolicy) {
            app(AchievementScoring::class)->fillPeriod($period);
        }

        return $period;
    }

    /** @param array<string, mixed> $input */
    private function publication(User $actor, array $input): AchievementAcademicYear
    {
        $data = Validator::make($input, ['id' => ['required', 'integer'], 'revision' => ['required', 'integer'],
            'student_publication' => ['required', 'boolean'], 'identity_mode' => ['required', Rule::in(['ALIAS', 'NAME'])],
            'public_identity_mode' => ['required', Rule::in(['ALIAS', 'NAME'])]])->validate();
        $period = AchievementAcademicYear::whereKey($data['id'])->lockForUpdate()->firstOrFail();

        return $this->period($actor, [...$period->only(['id', 'name', 'revision', 'policy_id', 'is_active', 'is_closed']),
            'starts_on' => $period->starts_on->format('Y-m-d'), 'ends_on' => $period->ends_on->format('Y-m-d'), ...$data,
            'public_identity_approved' => $input['public_identity_approved'] ?? false]);
    }

    /** @param array<string, mixed> $input */
    private function recalculate(User $actor, array $input): AchievementAcademicYear
    {
        $data = Validator::make($input, ['id' => ['required', 'integer'], 'revision' => ['required', 'integer'],
            'policy_id' => ['required', 'integer', Rule::exists('achievement_point_policies', 'id')->where('status', 'ACTIVE')]])->validate();
        $period = AchievementAcademicYear::whereKey($data['id'])->lockForUpdate()->firstOrFail();
        $this->revision($period, $data);
        $period->newQuery()->whereKey($period->id)->update(['policy_id' => $data['policy_id'], 'score_generation' => $period->score_generation + 1, 'revision' => $period->getAttribute('revision') + 1, 'updated_by' => $actor->id, 'updated_at' => now()]);
        $period->refresh();
        foreach (Achievement::whereRaw('DATE(COALESCE(activity_date, certificate_date)) BETWEEN ? AND ?', [$period->starts_on->format('Y-m-d'), $period->ends_on->format('Y-m-d')])->orderBy('id')->lazyById(100) as $record) {
            app(AchievementScoring::class)->calculate($record, true);
        }

        return $period;
    }

    /** @param array<string, mixed> $data */
    private function revision(Model $record, array $data): void
    {
        if ((int) ($data['revision'] ?? 0) !== (int) $record->getAttribute('revision')) {
            throw ValidationException::withMessages(['revision' => 'Konfigurasi berubah. Muat ulang terlebih dahulu.']);
        }
    }
}

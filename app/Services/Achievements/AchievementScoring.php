<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\AchievementAcademicYear;
use App\Models\AchievementOption;
use App\Models\AchievementPointPolicy;
use App\Models\AchievementScore;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AchievementScoring
{
    public const LEVELS = ['CITY' => 1, 'PROVINCE' => 2, 'NATIONAL' => 3, 'INTERNATIONAL' => 4];

    public const RANKS = ['FIRST' => 100, 'SECOND' => 80, 'THIRD' => 60, 'HOPE_1' => 40, 'HOPE_2' => 30, 'HOPE_3' => 20, 'APPRECIATION' => 10, 'PARTICIPANT' => 5];

    /** Serialize achievement/settings mutations on an existing immutable option identity.
     * This also protects overlap checks when there are no academic years yet.
     */
    public function lock(): void
    {
        AchievementOption::where('group', 'level')->orderBy('id')->lockForUpdate()->firstOrFail();
    }

    /** @return array<string, array<string, int>> */
    public function proposedRules(): array
    {
        $rules = [];
        foreach (self::RANKS as $rank => $weight) {
            foreach (self::LEVELS as $level => $multiplier) {
                $rules[$rank][$level] = $weight * $multiplier;
            }
        }

        return $rules;
    }

    public function period(?string $activity, ?string $certificate): ?AchievementAcademicYear
    {
        $date = $activity ?: $certificate;

        return $date ? AchievementAcademicYear::whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->first() : null;
    }

    public function assign(Achievement $record): ?AchievementAcademicYear
    {
        $period = $this->period($record->activity_date?->format('Y-m-d'), $record->certificate_date?->format('Y-m-d'));
        $record->newQuery()->whereKey($record->id)->update(['academic_year_id' => $period?->id]);
        $record->setAttribute('academic_year_id', $period?->id);

        return $period;
    }

    public function cents(int $points, string $method, int $members): int
    {
        return $method === 'SPLIT' ? intdiv($points * 100 + intdiv(max(1, $members), 2), max(1, $members)) : $points * 100;
    }

    public function calculate(Achievement $record, bool $explicitRecalculation = false): void
    {
        $period = $this->assign($record);
        if (! $period || $record->trashed() || $record->correction_required || $record->status !== 'VERIFIED' || $record->archived_at !== null || ($period->is_closed && ! $explicitRecalculation)) {
            return;
        }
        $policy = $period->policy;
        if (! $policy || $policy->getAttribute('status') !== 'ACTIVE') {
            return;
        }
        // Prepare approved scheduled scores now. current() excludes them until
        // their WIB calendar date, so no job or manual recalc is needed later.
        $record->loadMissing(['level', 'rank', 'participation', 'participants']);
        $rule = $policy->rules()->where('level_code', $record->level->code)->where('rank_code', $record->rank->code)->first();
        if (! $rule) {
            return;
        }
        $method = $record->participation->classification === 'GROUP' ? $policy->getAttribute('group_method') : 'FULL';
        if (! in_array($method, ['FULL', 'SPLIT'], true)) {
            return;
        }
        foreach ($record->participants as $participant) {
            AchievementScore::firstOrCreate([
                'achievement_id' => $record->id, 'academic_year_id' => $period->id, 'policy_id' => $policy->id,
                'generation' => $period->score_generation, 'revision' => $record->revision, 'participant_nim' => $participant->nim,
            ], ['user_id' => $participant->getAttribute('user_id'), 'participant_name' => $participant->name,
                'study_program' => $participant->study_program, 'base_points' => $rule->points,
                'points_cents' => $this->cents($rule->points, $method, $record->participants->count()), 'group_method' => $method, 'created_at' => now()]);
        }
    }

    /** One source of truth for eligible points; stale/reopened/archived rows never contribute. */
    public function current(): Builder
    {
        return DB::table('achievement_scores as s')->join('achievements as a', 'a.id', '=', 's.achievement_id')
            ->join('achievement_academic_years as y', 'y.id', '=', 's.academic_year_id')
            ->join('achievement_point_policies as policy', 'policy.id', '=', 's.policy_id')
            ->where('a.status', 'VERIFIED')->whereNull('a.archived_at')->whereNull('a.deleted_at')->where('a.correction_required', false)
            ->whereColumn('a.revision', 's.revision')->whereColumn('a.academic_year_id', 's.academic_year_id')
            ->whereColumn('y.policy_id', 's.policy_id')->whereColumn('y.score_generation', 's.generation')
            ->where('policy.status', 'ACTIVE')->whereDate('policy.effective_on', '<=', CarbonImmutable::today('Asia/Jakarta')->format('Y-m-d'));
    }

    /** @return list<array<string, mixed>> */
    public function preview(AchievementAcademicYear $period, AchievementPointPolicy $policy): array
    {
        $rules = $policy->rules()->get()->keyBy(fn ($rule) => $rule->rank_code.':'.$rule->level_code);

        return array_values(Achievement::where('status', 'VERIFIED')->whereNull('archived_at')->where('correction_required', false)
            ->whereRaw('DATE(COALESCE(activity_date, certificate_date)) BETWEEN ? AND ?', [$period->starts_on->format('Y-m-d'), $period->ends_on->format('Y-m-d')])
            ->with(['participants', 'level', 'rank'])->orderBy('id')->limit(20)->get()->map(function (Achievement $record) use ($rules): array {
                $points = (int) ($rules->get($record->rank->code.':'.$record->level->code)->points ?? 0);

                return ['competition' => $record->competition, 'members' => $record->participants->count(), 'full' => $this->cents($points, 'FULL', 1), 'split' => $this->cents($points, 'SPLIT', $record->participants->count())];
            })->all());
    }

    /** @return Collection<int, AchievementAcademicYear> */
    public function periods(): Collection
    {
        return AchievementAcademicYear::with('policy.rules')->get();
    }

    /** A read-only diagnosis; it never writes scores or guesses a period.
     * @param  Collection<int, AchievementAcademicYear>  $periods
     * @return array{code: string, message: string}
     */
    public function explain(Achievement $record, Collection $periods): array
    {
        $code = 'READY';
        $message = 'Poin internal tersedia.';
        $date = $record->activity_date ?? $record->certificate_date;
        $period = $date ? $periods->first(fn ($year) => $date->betweenIncluded($year->starts_on, $year->ends_on)) : null;
        if ($record->trashed()) {
            [$code, $message] = ['DELETED', 'Prestasi terhapus; poin tidak dihitung.'];
        } elseif ($record->status !== 'VERIFIED' || $record->correction_required) {
            [$code, $message] = ['UNVERIFIED', 'Poin menunggu verifikasi Admin atau PMB.'];
        } elseif ($record->archived_at !== null) {
            [$code, $message] = ['ARCHIVED', 'Prestasi diarsipkan; poin tidak dihitung.'];
        } elseif (! $date) {
            [$code, $message] = ['DATE', 'Tanggal perolehan dan sertifikat belum diisi. Lengkapi tanggal melalui perbaikan data.'];
        } elseif (! $period) {
            [$code, $message] = ['PERIOD', 'Tanggal prestasi tidak masuk tahun ajaran mana pun. Minta Admin memeriksa rentang kalender akademik.'];
        } elseif (! $period->policy || $period->policy->status !== 'ACTIVE') {
            [$code, $message] = ['POLICY', 'Poin menunggu aktivasi kebijakan.'];
        } elseif (! $this->effective($period->policy)) {
            [$code, $message] = ['EFFECTIVE', 'Tanggal berlaku kebijakan poin belum tiba.'];
        } elseif (! $period->policy->rules->contains(fn ($rule) => $rule->level_code === $record->level->code && $rule->rank_code === $record->rank->code)) {
            [$code, $message] = ['RULE', 'Bobot level dan capaian belum tersedia dalam kebijakan periode ini. Hubungi Admin.'];
        } elseif ($record->participants->isEmpty()) {
            [$code, $message] = ['IDENTITY', 'Identitas peserta belum tersedia. Lengkapi data peserta melalui perbaikan.'];
        } elseif ($record->getAttribute('member_points_cents') === null) {
            [$code, $message] = $period->is_closed
                ? ['CLOSED', 'Periode ditutup. Admin dapat meninjau dan menghitung ulang data historis.']
                : ['SNAPSHOT', 'Snapshot poin belum tersedia. Admin perlu meninjau penghitungan periode.'];
        } elseif ($record->participants->contains(fn ($member) => $member->user_id === null)) {
            [$code, $message] = ['UNLINKED', 'Poin tersimpan. Anggota tanpa tautan akun belum masuk leaderboard; minta petugas mencocokkan NIM dan akun.'];
        }

        return compact('code', 'message');
    }

    public function effective(AchievementPointPolicy $policy): bool
    {
        // A policy stores a DATE, not an instant in time. Comparing midnight UTC
        // with midnight WIB incorrectly deferred a policy by one calendar day.
        return $policy->effective_on->format('Y-m-d') <= CarbonImmutable::today('Asia/Jakarta')->format('Y-m-d');
    }

    /** @param Collection<int, Achievement> $records */
    public function annotate(Collection $records): void
    {
        $periods = $this->periods();
        foreach ($records as $record) {
            $record->setAttribute('point_state', $this->explain($record, $periods));
        }
    }

    /** Backfill under the caller's settings transaction and common scoring lock. */
    public function fillPeriod(AchievementAcademicYear $period): void
    {
        foreach (Achievement::where('status', 'VERIFIED')->whereNull('archived_at')->where('correction_required', false)
            ->whereRaw('DATE(COALESCE(activity_date, certificate_date)) BETWEEN ? AND ?', [$period->starts_on->format('Y-m-d'), $period->ends_on->format('Y-m-d')])
            ->orderBy('id')->lazyById(100) as $record) {
            $this->calculate($record, true);
        }
    }

    /** @param \Illuminate\Database\Eloquent\Builder<Achievement> $query
     * @return array{verified: int, scored: int, missing: int, reasons: array<string, int>}
     */
    public function summary(\Illuminate\Database\Eloquent\Builder $query): array
    {
        $periods = $this->periods();
        $summary = ['verified' => 0, 'scored' => 0, 'missing' => 0, 'reasons' => []];
        $query = app(AchievementQuery::class)->withPoints((clone $query)->where('status', 'VERIFIED'));
        foreach ($query->with(['participants', 'level', 'rank'])->orderBy('id')->lazyById(100) as $record) {
            $summary['verified']++;
            if ($record->getAttribute('member_points_cents') !== null) {
                $summary['scored']++;
            } else {
                $summary['missing']++;
                $message = $this->explain($record, $periods)['message'];
                $summary['reasons'][$message] = ($summary['reasons'][$message] ?? 0) + 1;
            }
        }

        return $summary;
    }
}

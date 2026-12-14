<?php

namespace App\Services\Agendas;

use App\Models\Agenda;
use App\Models\User;
use App\Policies\AgendaPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class AgendaCalendarQuery
{
    private const DAY_ALIASES = ['d1', 'd2', 'd3', 'd4', 'd5', 'd6', 'd7', 'd8', 'd9', 'd10', 'd11', 'd12', 'd13', 'd14', 'd15', 'd16', 'd17', 'd18', 'd19', 'd20', 'd21', 'd22', 'd23', 'd24', 'd25', 'd26', 'd27', 'd28', 'd29', 'd30', 'd31'];

    /** @return Builder<Agenda> */
    public function visibleTo(User $actor): Builder
    {
        Gate::forUser($actor)->authorize('viewAny', Agenda::class);
        $query = Agenda::query();
        if (app(AgendaPolicy::class)->administrator($actor)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($actor): void {
            $query->where(fn (Builder $q) => $q->where('is_active', true)->where('visibility', 'PUBLIC'));
            if ($actor->hasRole('kepala_bagian')) {
                $query->orWhere('division_id', $actor->division_id);
            } elseif ($actor->hasRole('kepala_lpka')) {
                $query->orWhereNull('division_id')->orWhere(fn (Builder $q) => $q->where('is_active', true)->where('visibility', 'INTERNAL'));
            }
        });
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function execute(array $filters, ?User $actor = null): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $month = CarbonImmutable::create((int) ($filters['year'] ?? $now->year), (int) ($filters['month'] ?? $now->month), 1, 0, 0, 0, 'Asia/Jakarta');
        $query = $actor ? $this->visibleTo($actor) : Agenda::published();
        foreach (['category', 'visibility', 'division_id', 'is_active'] as $field) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }
        $this->overlap($query, $month, $month->addMonth());
        $expressions = [];
        $bindings = [];
        foreach (self::DAY_ALIASES as $offset => $alias) {
            if ($offset >= $month->daysInMonth) {
                break;
            }
            $start = $month->addDays($offset);
            $expressions[] = 'SUM(CASE WHEN '.$this->predicate().' THEN 1 ELSE 0 END) AS '.$alias;
            array_push($bindings, ...$this->bounds($start, $start->addDay()));
        }
        $totals = (clone $query)->toBase()->selectRaw(implode(', ', $expressions), $bindings)->first();
        $cells = array_fill(0, $month->dayOfWeekIso - 1, null);
        for ($day = 1; $day <= $month->daysInMonth; $day++) {
            $date = $month->addDays($day - 1);
            $cells[] = ['day' => $day, 'date' => $date->format('Y-m-d'), 'count' => (int) ($totals->{'d'.$day} ?? 0), 'today' => $date->isSameDay($now)];
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }
        $selected = $filters['date'] ?? null;
        if (! $actor) {
            $query->select(Agenda::PUBLIC_COLUMNS);
        }
        if ($selected) {
            $date = CarbonImmutable::parse($selected, 'Asia/Jakarta')->startOfDay();
            $this->overlap($query, $date, $date->addDay());
        }

        return ['month' => $month, 'previousMonth' => $month->year === 1900 && $month->month === 1 ? null : $month->subMonth(), 'nextMonth' => $month->year === 2100 && $month->month === 12 ? null : $month->addMonth(), 'weeks' => array_chunk($cells, 7), 'selectedDate' => $selected, 'filters' => $filters, 'agendas' => $query->with('division:id,name')->orderBy('start_at')->orderBy('id')->paginate(20)->withQueryString()];
    }

    /** @return Collection<int, Agenda> */
    public function homepage(): Collection
    {
        $now = CarbonImmutable::now('UTC')->format('Y-m-d H:i:s');

        return Agenda::published()->where(fn (Builder $q) => $q->where('start_at', '>=', $now)->orWhere('end_at', '>', $now))->orderBy('start_at')->orderBy('id')->limit(4)->get(['id', 'title', 'category', 'start_at', 'end_at', 'location', 'visibility', 'is_active']);
    }

    /** @param Builder<Agenda> $query */
    private function overlap(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->whereRaw($this->predicate(), $this->bounds($start, $end));
    }

    /** @return literal-string */
    private function predicate(): string
    {
        // Durations are [start,end); a missing or equal end is a point event.
        return 'start_at < ? AND (end_at > ? OR ((end_at IS NULL OR end_at = start_at) AND start_at >= ?))';
    }

    /** @return list<string> */
    private function bounds(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return [$end->utc()->format('Y-m-d H:i:s'), $start->utc()->format('Y-m-d H:i:s'), $start->utc()->format('Y-m-d H:i:s')];
    }
}

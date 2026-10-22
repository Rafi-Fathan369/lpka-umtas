<?php

namespace App\Services\PublicWebsite;

use App\Models\Agenda;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class HomepageCalendar
{
    /** @param Collection<int, Agenda> $agendas
     * @return array{month: CarbonImmutable, weeks: list<list<array{day: int, date: string, count: int, today: bool}|null>>}
     */
    public function present(Collection $agendas): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $month = $today->startOfMonth();
        $first = $agendas->first()?->start_at->setTimezone('Asia/Jakarta');
        if ($first !== null && $first->greaterThanOrEqualTo($month->addMonth()) && $first->year <= 2100) {
            $month = $first->startOfMonth();
        }
        $cells = array_fill(0, $month->dayOfWeekIso - 1, null);
        for ($day = 1; $day <= $month->daysInMonth; $day++) {
            $date = $month->addDays($day - 1);
            $start = $date->utc();
            $end = $date->addDay()->utc();
            $count = $agendas->filter(function (Agenda $agenda) use ($start, $end): bool {
                $eventStart = $agenda->start_at;
                $eventEnd = $agenda->end_at;
                if ($eventEnd === null || $eventEnd->equalTo($eventStart)) {
                    return $eventStart->greaterThanOrEqualTo($start) && $eventStart->lessThan($end);
                }

                return $eventStart->lessThan($end) && $eventEnd->greaterThan($start);
            })->count();
            $cells[] = ['day' => $day, 'date' => $date->format('Y-m-d'), 'count' => $count, 'today' => $date->isSameDay($today)];
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return ['month' => $month, 'weeks' => array_chunk($cells, 7)];
    }
}

@php($calendarRoute = $internal ? 'agendas.index' : 'public.agendas')
<section aria-labelledby="calendar-heading" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 id="calendar-heading" class="text-xl font-semibold">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
        <div class="flex flex-wrap gap-4 text-sm">
            @if($previousMonth)<a class="underline underline-offset-4" rel="prev" href="{{ route($calendarRoute, array_replace(Arr::except($filters, ['date', 'page']), ['month' => $previousMonth->month, 'year' => $previousMonth->year])) }}">Bulan sebelumnya</a>@endif
            <a class="underline underline-offset-4" href="{{ route($calendarRoute) }}">Bulan ini</a>
            @if($nextMonth)<a class="underline underline-offset-4" rel="next" href="{{ route($calendarRoute, array_replace(Arr::except($filters, ['date', 'page']), ['month' => $nextMonth->month, 'year' => $nextMonth->year])) }}">Bulan berikutnya</a>@endif
        </div>
    </div>
    <p class="text-sm text-zinc-600">Waktu Indonesia Barat (WIB). Pilih tanggal untuk melihat agenda hari tersebut.</p>
    <div class="overflow-x-auto">
        <table class="w-full table-fixed border-collapse border border-zinc-300 text-center text-sm">
            <caption class="sr-only">Kalender agenda {{ $month->locale('id')->translatedFormat('F Y') }}, WIB</caption>
            <thead><tr>@foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)<th scope="col" class="border border-zinc-300 bg-zinc-50 p-2 text-zinc-900">{{ $day }}</th>@endforeach</tr></thead>
            <tbody>@foreach($weeks as $week)<tr>@foreach($week as $cell)<td class="border border-zinc-300 align-top">
                @if($cell)<a href="{{ route($calendarRoute, array_replace(Arr::except($filters, ['page']), ['month' => $month->month, 'year' => $month->year, 'date' => $cell['date']])) }}" class="block min-h-20 p-2 hover:bg-zinc-100 focus-visible:outline focus-visible:outline-2 {{ $selectedDate === $cell['date'] ? 'bg-zinc-100 font-semibold text-zinc-900' : '' }}" aria-label="{{ $cell['date'] }}, {{ $cell['count'] }} agenda" @if($cell['today']) aria-current="date" @endif><span>{{ $cell['day'] }}</span>@if($cell['count'])<span class="mt-2 block text-xs">{{ $cell['count'] }} <span class="hidden sm:inline">agenda</span></span>@endif</a>@endif
            </td>@endforeach</tr>@endforeach</tbody>
        </table>
    </div>
</section>

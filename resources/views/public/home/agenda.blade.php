<section class="home-agenda" aria-labelledby="agenda-heading">
    <div class="home-section-heading"><div><p class="home-eyebrow">Kalender kegiatan</p><h2 id="agenda-heading">Agenda Terdekat</h2></div><a href="{{ route('public.agendas') }}" class="home-more-link">Lihat semua agenda <span aria-hidden="true">→</span></a></div>
    <div class="home-agenda-layout">
    <div class="home-mini-calendar" aria-label="Kalender agenda terdekat">
        <div class="home-calendar-heading"><p>{{ $homeCalendar['month']->locale('id')->translatedFormat('F Y') }}</p><span>WIB</span></div>
        <div class="home-calendar-weekdays" aria-hidden="true">@foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)<span>{{ $weekday }}</span>@endforeach</div>
        <ol class="home-calendar-days" aria-label="Tanggal {{ $homeCalendar['month']->locale('id')->translatedFormat('F Y') }}">
            @foreach($homeCalendar['weeks'] as $week)@foreach($week as $cell)
                <li>@if($cell)<a href="{{ route('public.agendas', ['month' => $homeCalendar['month']->month, 'year' => $homeCalendar['month']->year, 'date' => $cell['date']]) }}" class="{{ $cell['count'] ? 'has-event' : '' }}" aria-label="{{ $cell['date'] }}{{ $cell['count'] ? ', '.$cell['count'].' agenda terdekat' : ', buka kalender publik' }}" @if($cell['today']) aria-current="date" @endif>{{ $cell['day'] }}@if($cell['count'])<span class="home-calendar-dot" aria-hidden="true"></span>@endif</a>@endif</li>
            @endforeach@endforeach
        </ol>
        <p class="home-calendar-legend"><span aria-hidden="true"></span>Penanda mengikuti agenda terdekat di samping.</p>
        <a href="{{ route('public.agendas', ['month' => $homeCalendar['month']->month, 'year' => $homeCalendar['month']->year]) }}" class="home-calendar-open">Buka kalender lengkap <x-public-division-icon name="arrow" /></a>
    </div>
    <ul class="home-agenda-list">
        @forelse($agendas as $agenda)
            @php($startWib = $agenda->start_at->setTimezone('Asia/Jakarta'))
            <li>
                <time class="home-agenda-date" datetime="{{ $agenda->start_at->toIso8601String() }}"><strong>{{ $startWib->format('d') }}</strong><span>{{ $startWib->locale('id')->translatedFormat('M Y') }}</span></time>
                <div class="home-agenda-info">
                    @if($loop->first)<span class="home-agenda-badge">{{ $agenda->start_at->lessThanOrEqualTo(now('UTC')) ? 'Sedang berlangsung' : 'Terdekat' }}</span>@endif
                    <h3><a href="{{ route('public.agenda', $agenda) }}">{{ $agenda->title }}</a></h3>
                    <p class="home-agenda-time"><span class="sr-only">Waktu: </span>@include('agendas.schedule')</p>
                    @if($agenda->location)<p class="home-agenda-location">{{ $agenda->location }}</p>@endif
                </div>
                <a href="{{ route('public.agenda', $agenda) }}" class="home-agenda-arrow" aria-label="Detail agenda {{ $agenda->title }}"><span aria-hidden="true">→</span></a>
            </li>
        @empty
            <li class="home-empty">Belum ada agenda publik yang akan datang.</li>
        @endforelse
    </ul>
    </div>
</section>

<section class="home-agenda" aria-labelledby="agenda-heading">
    <div class="home-section-heading"><h2 id="agenda-heading">Agenda Terdekat</h2><a href="{{ route('public.agendas') }}" class="home-more-link">Lihat Semua<span class="sr-only"> Agenda</span> <span aria-hidden="true">→</span></a></div>
    <ul class="home-agenda-list">
        @forelse($agendas as $agenda)
            @php($startWib = $agenda->start_at->setTimezone('Asia/Jakarta'))
            <li>
                <time class="home-agenda-date" datetime="{{ $agenda->start_at->toIso8601String() }}"><strong>{{ $startWib->format('d') }}</strong><span>{{ $startWib->locale('id')->translatedFormat('M Y') }}</span></time>
                <div class="home-agenda-info">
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
</section>

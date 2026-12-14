<section class="public-content-section" aria-labelledby="agenda-list-heading">
    <div class="public-section-title">
        <h2 id="agenda-list-heading">{{ $selectedDate ? 'Agenda tanggal '.\Carbon\CarbonImmutable::parse($selectedDate)->format('d/m/Y') : 'Daftar agenda bulan ini' }}</h2>
        @if($selectedDate)<a class="public-text-link" href="{{ route('public.agendas', Arr::except($filters, ['date', 'page'])) }}">Semua tanggal bulan ini</a>@endif
    </div>
    <p class="public-meta">{{ $agendas->total() }} agenda yang dapat diakses.</p>
    <div class="public-agenda-list">
        @forelse($agendas as $agenda)
            <article class="public-agenda-row">
                <time class="public-agenda-date" datetime="{{ $agenda->start_at->toIso8601String() }}"><strong>{{ $agenda->start_at->setTimezone('Asia/Jakarta')->format('d') }}</strong><span>{{ $agenda->start_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('M Y') }}</span></time>
                <div><p class="public-meta">{{ $agenda->category->label() }}</p><h3><a href="{{ route('public.agenda', $agenda) }}">{{ $agenda->title }}</a></h3><p class="public-meta">@include('agendas.schedule')</p>@if($agenda->location)<p class="public-meta">{{ $agenda->location }}</p>@endif</div>
            </article>
        @empty<x-public-empty>Belum ada agenda untuk periode dan filter ini.</x-public-empty>@endforelse
    </div>
    <div class="public-pagination">{{ $agendas->links() }}</div>
</section>

<section class="home-organizations" aria-labelledby="ormawa-heading">
    <div class="home-section-heading"><div><h2 id="ormawa-heading">Organisasi Mahasiswa</h2><p class="home-section-subtitle">ORMAWA UMTAS</p></div><a href="{{ route('public.ormawas') }}" class="home-more-link">Lihat Semua<span class="sr-only"> ORMAWA</span> <span aria-hidden="true">→</span></a></div>
    <div class="home-organization-grid">
        @forelse($ormawas as $ormawa)
            <article class="home-organization-item">
                <a href="{{ route('public.ormawa', $ormawa->slug) }}">
                    <x-public-media :reference="$ormawa->logo" kind="ormawa" :identifier="$ormawa->slug" :alt="$ormawa->logo_alt ?: $ormawa->name" width="80" height="80" class="home-organization-logo" />
                    <h3>{{ $ormawa->name }}</h3>
                    <p>{{ $ormawa->category->label() }}</p>
                    @if($ormawa->abbreviation)<span>{{ $ormawa->abbreviation }}</span>@endif
                </a>
            </article>
        @empty
            <p class="home-empty">Informasi ORMAWA sedang dilengkapi oleh pengelola LPKA.</p>
        @endforelse
    </div>
</section>

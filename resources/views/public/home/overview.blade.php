<section class="public-container home-overview" aria-labelledby="home-overview-heading">
    <article class="home-overview-profile">
        <p class="home-eyebrow">Mengenal LPKA</p>
        <h2 id="home-overview-heading">{{ $profileOverview?->title ?? 'Tentang LPKA' }}</h2>
        <p>{{ \Illuminate\Support\Str::limit(\App\Services\PublicWebsite\PublicProfileContent::paragraphs($profileOverview?->content)[0] ?? $site?->short_description ?: 'Informasi dan layanan kemahasiswaan serta alumni Universitas Muhammadiyah Tasikmalaya.', 240) }}</p>
        @if($profileOverview)<a class="home-more-link" href="{{ route('public.profile', $profileOverview->slug) }}">Kenali lembaga <x-public-division-icon name="arrow" /></a>@else<a class="home-more-link" href="{{ route('public.contact') }}">Hubungi LPKA <x-public-division-icon name="arrow" /></a>@endif
    </article>
    <div class="home-overview-services" aria-labelledby="home-services-heading">
        <div class="home-section-heading"><div><p class="home-eyebrow">Informasi layanan</p><h2 id="home-services-heading">Mulai dari kebutuhan Anda.</h2></div><a class="home-more-link" href="{{ route('public.services') }}">Semua layanan <x-public-division-icon name="arrow" /></a></div>
        <ul>@forelse($featuredServices as $featuredService)<li><a href="{{ route('public.service', $featuredService->slug) }}"><span class="home-service-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span><strong>{{ $featuredService->name }}</strong>@if(filled($featuredService->description))<small>{{ \Illuminate\Support\Str::limit($featuredService->description, 100) }}</small>@endif</span><x-public-division-icon name="arrow" /></a></li>@empty<li class="home-empty">Informasi layanan dapat diperoleh melalui <a href="{{ route('public.contact') }}">kontak LPKA</a>.</li>@endforelse</ul>
    </div>
</section>

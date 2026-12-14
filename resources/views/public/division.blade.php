@extends('public.layout')
@section('title', $division->name)
@section('content')
@php
    $media = app(\App\Services\PublicWebsite\PublicMedia::class);
    $hasDivisionPhoto = $media->path($division->hero_image) !== null;
    $hasCampusPhoto = !$hasDivisionPhoto && $media->path($site?->hero_image) !== null;
    $hasHeroPhoto = $hasDivisionPhoto || $hasCampusPhoto;
@endphp
<div class="division-page" data-division-page data-division-code="{{ $division->code }}">
    <section class="division-hero division-hero-editorial {{ $hasHeroPhoto ? 'has-photo' : 'has-pattern' }}" aria-labelledby="page-heading">
        @if($hasHeroPhoto)
        <div class="division-media division-media-hero division-hero-backdrop"><img src="{{ route('public.image', $hasDivisionPhoto ? ['division', $division->slug] : ['hero', 'institution'], false) }}" alt="{{ $hasDivisionPhoto ? ($division->hero_alt ?: $division->name) : ($site->hero_alt ?: 'Dokumentasi LPKA UMTAS') }}" width="1600" height="900" loading="eager" fetchpriority="high" decoding="async"></div>
        @else<div class="division-hero-ambient" aria-hidden="true"><span>{{ $division->code }}</span></div>@endif
        <div class="public-container">
            <nav aria-label="Jejak navigasi" class="public-breadcrumb">
                <ol><li><a href="{{ route('home') }}">Beranda</a></li><li>Bagian</li><li><span aria-current="page">{{ $division->code }}</span></li></ol>
            </nav>
            <div class="division-hero-grid">
                <div class="division-hero-copy">
                    <p class="public-eyebrow">Bagian {{ $division->code }} <span aria-hidden="true">/</span> LPKA UMTAS</p>
                    <h1 id="page-heading">{{ $division->name }}</h1>
                    <p class="division-intro">{{ \Illuminate\Support\Str::limit($division->description ?: 'Informasi dan layanan Bagian '.$division->name.' untuk sivitas akademika UMTAS.', 220) }}</p>
                    <div class="division-hero-actions"><a class="public-button division-hero-action" href="#division-services">Jelajahi layanan <x-public-division-icon name="arrow" /></a><a class="public-button division-hero-secondary" href="{{ $division->code === 'PMB' && $publicAchievements['visible'] ? '#division-achievements' : '#division-profile' }}">{{ $division->code === 'PMB' && $publicAchievements['visible'] ? 'Prestasi Mahasiswa' : 'Profil bagian' }}</a></div>
                </div>
            </div>
        </div>
    </section>
    <nav class="division-section-nav" aria-label="Isi halaman bagian">
        <div class="public-container"><div class="division-tab-rail">
            <a href="#division-profile">Profil & pengelola</a><a href="#division-services">Layanan</a>
            @if($division->code === 'PMB' && $publicAchievements['visible'])<a href="#division-achievements">Prestasi Mahasiswa</a>@endif
            @if($division->code === 'PMB')<a href="#division-organizations">Organisasi Mahasiswa</a>@endif
            @if($posts->isNotEmpty())<a href="#division-news">Berita</a>@endif
            @if($agendas->isNotEmpty())<a href="#division-agendas">Agenda</a>@endif
        </div></div>
    </nav>
    <div class="public-container division-body">
        <section id="division-profile" class="division-profile division-section" aria-labelledby="division-profile-heading" data-division-reveal>
            <div class="division-profile-copy">
                <p class="public-eyebrow">Mengenal bagian</p>
                <h2 id="division-profile-heading">{{ $division->duties ? 'Tugas dan fungsi' : 'Informasi bagian' }}</h2>
                @if($division->duties && mb_strlen((string) $division->description) > 220)<p class="division-profile-summary">{{ $division->description }}</p>@endif
                <div class="public-prose">{{ $division->duties ?: $division->description ?: 'Temukan layanan bagian dan informasi publik LPKA melalui halaman ini.' }}</div>
                <a class="public-text-link" href="{{ route('public.contact') }}">Hubungi LPKA <x-public-division-icon name="arrow" /></a>
            </div>
            <aside class="division-managers" aria-labelledby="division-managers-heading">
                <h2 id="division-managers-heading">Pengelola Bagian</h2>
                @forelse($managers as $manager)
                    <article class="division-manager">
                        <x-public-division-media :reference="$manager->getAttribute('photo')" kind="organization" :identifier="$manager->getKey()" :alt="$manager->getAttribute('photo_alt') ?: 'Foto '.$manager->getAttribute('name')" variant="person" />
                        <div><p class="division-manager-position">{{ $manager->getAttribute('position') }}</p>@if(filled($manager->getAttribute('name')))<h3>{{ $manager->getAttribute('name') }}</h3>@endif</div>
                    </article>
                @empty
                    <div class="division-manager">
                        <x-public-division-media :reference="null" kind="organization" identifier="" alt="" variant="person" />
                        <div><p class="division-manager-position">Kepala Bagian {{ $division->name }}</p><p class="division-muted">Informasi pengelola dapat diperoleh melalui kontak LPKA.</p></div>
                    </div>
                @endforelse
            </aside>
        </section>
        <section id="division-services" class="division-section" aria-labelledby="division-services-heading" data-division-reveal>
            <div class="public-section-title"><div><p class="public-eyebrow">Layanan {{ $division->code }}</p><h2 id="division-services-heading">Pilih layanan yang Anda perlukan</h2></div><a class="public-text-link" href="{{ route('public.services') }}">Semua layanan <x-public-division-icon name="arrow" /></a></div>
            <div class="division-service-grid">
                @forelse($services as $service)<x-public-division-service :service="$service" />
                @empty<p class="division-empty">Untuk informasi layanan bagian, silakan <a class="public-text-link" href="{{ route('public.contact') }}">hubungi LPKA</a>.</p>@endforelse
            </div>
        </section>
        @if($division->code === 'PMB')@include('public.achievements.leaderboard')@endif
    </div>
    @if($division->code === 'PMB')
        <section id="division-organizations" class="division-organizations division-section" aria-labelledby="division-organizations-heading" data-division-reveal>
            <div class="public-container">
                <div class="public-section-title"><div><p class="public-eyebrow">Kehidupan kemahasiswaan</p><h2 id="division-organizations-heading">Organisasi Mahasiswa</h2></div><a class="public-text-link" href="{{ route('public.ormawas') }}">Lihat Semua Organisasi <x-public-division-icon name="arrow" /></a></div>
                <div class="division-organization-grid">
                    @forelse($ormawas as $ormawa)<x-public-division-organization :ormawa="$ormawa" />
                    @empty<p class="division-empty">Kenali organisasi mahasiswa UMTAS melalui <a class="public-text-link" href="{{ route('public.ormawas') }}">direktori organisasi</a>.</p>@endforelse
                </div>
            </div>
        </section>
    @endif
    <div class="public-container division-body">
        @if($posts->isNotEmpty())
            <section id="division-news" class="division-section" aria-labelledby="division-news-heading" data-division-reveal>
                <div class="public-section-title"><div><p class="public-eyebrow">Kabar {{ $division->code }}</p><h2 id="division-news-heading">Berita bagian</h2></div></div>
                @include('public.news-list')
                @if($posts->hasPages())<div class="public-pagination">{{ $posts->fragment('division-news')->links() }}</div>@endif
            </section>
        @endif
        @if($agendas->isNotEmpty())
            <section id="division-agendas" class="division-section" aria-labelledby="division-agendas-heading" data-division-reveal>
                <div class="public-section-title"><div><p class="public-eyebrow">Kegiatan {{ $division->code }}</p><h2 id="division-agendas-heading">Agenda mendatang</h2></div><a class="public-text-link" href="{{ route('public.agendas') }}">Kalender LPKA <x-public-division-icon name="arrow" /></a></div>
                @foreach($agendas as $agenda)
                    <article class="public-agenda-row">
                        <time class="public-agenda-date" datetime="{{ $agenda->start_at->toIso8601String() }}"><strong>{{ $agenda->start_at->setTimezone('Asia/Jakarta')->format('d') }}</strong><span>{{ $agenda->start_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('M Y') }}</span></time>
                        <div><p class="public-meta">{{ $agenda->category->label() }}</p><h3><a href="{{ route('public.agenda', $agenda) }}">{{ $agenda->title }}</a></h3><p class="public-meta">@include('agendas.schedule')</p>@if($agenda->location)<p class="public-meta">{{ $agenda->location }}</p>@endif</div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
</div>
@endsection

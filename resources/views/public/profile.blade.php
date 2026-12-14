@extends('public.layout')
@section('title', $page->title)
@section('description', $page->meta_description ?? $site?->short_description ?? '')
@section('content')
@php
    $profileContent = \App\Services\PublicWebsite\PublicProfileContent::class;
    $bannerAvailable = $page->slug === 'tentang-lpka' && app(\App\Services\PublicWebsite\PublicMedia::class)->path($page->banner_image) !== null;
    $heroBanner = $page->slug === 'tentang-lpka'
        ? ($bannerAvailable ? ['url' => route('public.image', ['profile', $page->slug]), 'alt' => $page->banner_alt, 'x' => (int) $page->banner_x, 'y' => (int) $page->banner_y] : null)
        : app(\App\Services\PublicWebsite\PublicSiteQuery::class)->pageBanner($site);
    $profileLinks = ['tentang-lpka' => 'Tentang LPKA', 'struktur-organisasi' => 'Struktur Organisasi', 'tugas-fungsi' => 'Tugas & Fungsi'];
@endphp
<div class="profile-page" data-profile-page>
    <section class="profile-hero {{ $heroBanner ? 'has-photo' : '' }}" aria-labelledby="page-heading">
        @if($heroBanner)<img class="profile-hero-photo" src="{{ $heroBanner['url'] }}" alt="{{ $heroBanner['alt'] }}" width="1600" height="900" fetchpriority="high" decoding="async" style="object-position:{{ $heroBanner['x'] }}% {{ $heroBanner['y'] }}%">@endif
        <div class="public-container profile-hero-inner" data-profile-reveal>
            <nav aria-label="Jejak navigasi" class="public-breadcrumb"><ol><li><a href="{{ route('home') }}">Beranda</a></li><li>Profil</li><li><span aria-current="page">{{ $page->title }}</span></li></ol></nav>
            <div class="profile-hero-grid">
                <div><p class="public-eyebrow">Universitas Muhammadiyah Tasikmalaya</p><h1 id="page-heading">{{ $page->title }}</h1><p class="profile-hero-caption">Lembaga Pengembangan Kemahasiswaan dan Alumni</p></div>
            </div>
        </div>
    </section>
    <nav class="profile-navigation" aria-label="Halaman profil"><div class="public-container">@foreach($profileLinks as $slug => $label)<a href="{{ route('public.profile', $slug) }}" @if($page->slug === $slug) aria-current="page" @endif>{{ $label }}<x-public-division-icon name="arrow" /></a>@endforeach</div></nav>
    <div class="public-container profile-body">
        @if($page->slug === 'tentang-lpka')
            <section class="profile-introduction profile-section" aria-labelledby="profile-introduction-heading" data-profile-reveal>
                <div class="profile-section-heading"><p class="public-eyebrow">Sekilas LPKA</p><h2 id="profile-introduction-heading">Kemahasiswaan<br>dan alumni UMTAS.</h2><a class="public-text-link" href="{{ route('public.profile', 'struktur-organisasi') }}">Kenali pengelola <x-public-division-icon name="arrow" /></a>
                    @if($bannerAvailable)<figure class="profile-intro-photo"><img src="{{ route('public.image', ['profile', $page->slug]) }}" alt="{{ $page->banner_alt }}" width="900" height="600" loading="lazy" style="object-position:{{ (int) $page->banner_x }}% {{ (int) $page->banner_y }}%"></figure>@endif
                </div>
                <div class="profile-copy profile-intro-panel">@foreach($profileContent::paragraphs($page->content) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
            </section>
            @if(filled($page->goals))
                <section class="profile-goals profile-section" aria-labelledby="profile-goals-heading" data-profile-reveal>
                    <div class="profile-section-heading"><p class="public-eyebrow">Arah lembaga</p><h2 id="profile-goals-heading">Tujuan LPKA</h2></div>
                    <ol class="profile-goal-list">@foreach($profileContent::lines($page->goals) as $goal)<li><span class="profile-item-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><x-public-division-icon :name="['academic', 'people', 'spark', 'briefcase', 'heart'][$loop->index % 5]" /><p>{{ $goal }}</p></li>@endforeach</ol>
                </section>
            @endif
            <section class="profile-role profile-section" aria-labelledby="profile-role-heading" data-profile-reveal>
                <div class="profile-role-panel"><p class="public-eyebrow">Peran dan kiprah</p><h2 id="profile-role-heading">Mendampingi potensi.<br>Menguatkan sinergi.</h2><div class="profile-copy">@foreach($profileContent::paragraphs($page->role_content) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div></div>
                <aside class="profile-divisions" aria-label="Bagian utama LPKA"><h3>Bagian utama LPKA</h3>@foreach($publicDivisions as $division)<a href="{{ route('public.division', $division->slug) }}"><span>{{ $division->code }}</span><strong>{{ $division->name }}</strong><x-public-division-icon name="arrow" /></a>@endforeach</aside>
            </section>
            @if(filled($page->activities))
                <section class="profile-activities profile-section" aria-labelledby="profile-activities-heading" data-profile-reveal><div class="profile-section-heading"><p class="public-eyebrow">Lingkup kegiatan</p><h2 id="profile-activities-heading">Ruang pengembangan mahasiswa.</h2></div><ul>@foreach($profileContent::lines($page->activities) as $activity)<li><x-public-division-icon name="check" /><span>{{ $activity }}</span></li>@endforeach</ul></section>
            @endif
        @elseif($page->slug === 'struktur-organisasi')
            <section class="profile-section" aria-label="Pengelola LPKA">
                <div class="profile-structure-intro profile-copy">@foreach($profileContent::paragraphs($page->content) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
                <section class="profile-chart" aria-label="Bagan internal LPKA">@include('public.profile-tree', ['parentId' => null, 'visited' => [], 'depth' => 0])</section>
                @php($structurePath = app(\App\Services\PublicWebsite\PublicMedia::class)->path($site?->structure_image))
                @if($structurePath !== null)
                    @php($dimensions = getimagesize(\Illuminate\Support\Facades\Storage::disk('public_media')->path($structurePath)))
                    <details class="profile-official-chart"><summary>Gambar bagan organisasi resmi <x-public-division-icon name="arrow" /></summary><figure class="public-structure"><a href="{{ route('public.image', ['structure', 'institution']) }}" target="_blank" rel="noopener noreferrer" aria-label="Buka gambar struktur organisasi ukuran penuh"><img src="{{ route('public.image', ['structure', 'institution']) }}" alt="{{ $site->structure_image_alt }}" width="{{ $dimensions[0] }}" height="{{ $dimensions[1] }}" loading="lazy" class="public-structure-image"></a><figcaption>{{ $site->structure_image_alt }} <span>Buka gambar untuk melihat ukuran penuh.</span></figcaption></figure></details>
                @endif
            </section>
        @else
            <section class="profile-section" aria-labelledby="profile-functions-heading" data-profile-reveal>
                <div class="profile-section-heading"><p class="public-eyebrow">Mandat lembaga</p><h2 id="profile-functions-heading">Fungsi utama LPKA</h2></div>
                <div class="profile-copy profile-duty-intro">@foreach($profileContent::paragraphs($page->content) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
                @if(filled($page->functions))<ol class="profile-functions">@foreach($profileContent::lines($page->functions) as $function)<li><x-public-division-icon :name="['academic', 'people', 'briefcase', 'heart', 'check'][$loop->index % 5]" /><span class="profile-item-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $function }}</h3></li>@endforeach</ol>@endif
            </section>
            @if(filled($page->programs))
                <section class="profile-programs profile-section" aria-labelledby="profile-programs-heading" data-profile-reveal>
                    <div class="profile-section-heading"><p class="public-eyebrow">Koordinasi dan pelaksanaan</p><h2 id="profile-programs-heading">Program kegiatan<br>Kepala LPKA</h2><a class="public-text-link" href="{{ route('public.profile', 'struktur-organisasi') }}">Struktur pengelola <x-public-division-icon name="arrow" /></a></div>
                    <div class="profile-program-list">@foreach($profileContent::lines($page->programs) as $program)<details @if($loop->first) open @endif><summary><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ \Illuminate\Support\Str::limit($program, 75) }}</strong><x-public-division-icon name="arrow" /></summary><p>{{ $program }}</p></details>@endforeach</div>
                </section>
            @endif
        @endif
        <aside class="profile-contact"><div><p class="public-eyebrow">Layanan & informasi</p><h2>Terhubung dengan LPKA.</h2></div><a class="public-button" href="{{ route('public.contact') }}">Hubungi LPKA <x-public-division-icon name="arrow" /></a></aside>
    </div>
</div>
@endsection

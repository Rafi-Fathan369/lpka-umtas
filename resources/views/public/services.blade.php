@extends('public.layout')
@section('title', 'Ajukan Layanan')
@section('description', 'Temukan layanan LPKA UMTAS, periksa persyaratan, dan ajukan melalui jalur resmi yang tersedia.')
@section('content')
<div class="service-portal" data-service-portal>
    <section class="service-hero" aria-labelledby="page-heading">
        <div class="public-container service-hero-layout">
            <div class="service-hero-copy" data-portal-reveal>
                <nav class="service-breadcrumb" aria-label="Jejak navigasi"><a href="{{ route('home') }}">Beranda</a><span aria-hidden="true">/</span><span aria-current="page">Ajukan Layanan</span></nav>
                <p class="service-eyebrow">LAYANAN LPKA</p>
                <h1 id="page-heading">Ajukan <span>Layanan</span></h1>
                <p class="service-intro">Mulai kebutuhan kemahasiswaan Anda di sini. Temukan layanan, siapkan dokumen, dan ikuti proses pengajuan dalam satu tempat.</p>
                <ul class="service-benefits">
                    <li><x-sidebar-icon name="files"/><span>Persyaratan jelas</span></li>
                    <li><x-sidebar-icon name="sliders"/><span>Proses terarah</span></li>
                    <li><x-sidebar-icon name="archive"/><span>Status dapat dipantau</span></li>
                </ul>
                <a class="service-hero-cta" href="#service-catalogue">Temukan layanan <span aria-hidden="true">&darr;</span></a>
            </div>
            <div class="service-hero-media" data-portal-reveal>
                @php
                    $hasHero = app(\App\Services\PublicWebsite\PublicMedia::class)->path($site?->getAttribute('services_hero_image')) !== null;
                @endphp
                <div class="service-photo-frame" style="--hero-x: {{ max(0, min(100, (int) ($site?->getAttribute('services_hero_x') ?? 50))) }}%; --hero-y: {{ max(0, min(100, (int) ($site?->getAttribute('services_hero_y') ?? 50))) }}%; --hero-shade: {{ max(0, min(70, (int) ($site?->getAttribute('services_hero_shade') ?? 30))) / 100 }}">
                    @if($hasHero)<img class="service-photo" src="{{ route('public.image', ['services', 'institution']) }}" alt="{{ $site?->getAttribute('services_hero_alt') }}" width="800" height="680" fetchpriority="high"><div class="service-photo-shade" aria-hidden="true"></div>
                    @else<x-service-portal-art class="service-hero-art"/>@endif
                </div>
                <div class="service-float-card"><span class="service-float-icon"><x-sidebar-icon name="files"/></span><div><strong>Layanan dalam satu portal</strong><p>Ajukan. Pantau. Tindak lanjuti.</p></div></div>
                <span class="service-orbit" aria-hidden="true"></span>
            </div>
        </div>
    </section>
    <section id="service-catalogue" class="public-container service-catalogue" aria-labelledby="catalogue-title">
        <header class="service-catalogue-heading"><div><p class="service-eyebrow">PILIH SESUAI KEBUTUHAN</p><h2 id="catalogue-title">Layanan untuk Anda</h2><p>Periksa persyaratan sebelum memulai pengajuan.</p></div><a href="{{ route('guest-submissions.tracking') }}" class="service-tracking-link">Sudah mengajukan? Cek status <span aria-hidden="true">&rarr;</span></a></header>
        <form class="service-filter-form" method="GET" action="{{ route('public.services') }}" data-service-filters>
            <fieldset class="service-filter-pills"><legend class="sr-only">Filter bagian penanggung jawab</legend>
                <button name="bagian" value="" type="submit" class="{{ $selectedDivision === '' ? 'is-active' : '' }}" aria-pressed="{{ $selectedDivision === '' ? 'true' : 'false' }}">Semua</button>
                @foreach($divisions as $division)<button type="submit" name="bagian" value="{{ $division->code }}" class="{{ $selectedDivision === $division->code ? 'is-active' : '' }}" aria-pressed="{{ $selectedDivision === $division->code ? 'true' : 'false' }}" title="{{ $division->name }}">{{ $division->code }}</button>@endforeach
                <button type="submit" name="bagian" value="lpka" class="{{ $selectedDivision === 'lpka' ? 'is-active' : '' }}" aria-pressed="{{ $selectedDivision === 'lpka' ? 'true' : 'false' }}">LPKA</button>
            </fieldset>
            <div class="service-search"><label class="sr-only" for="service-search">Cari layanan</label><x-sidebar-icon name="sliders"/><input id="service-search" name="q" type="search" maxlength="100" value="{{ $search }}" placeholder="Cari layanan..."><button type="submit" name="bagian" value="{{ $selectedDivision }}">Cari</button></div>
        </form>
        <div data-service-results>
            <p class="service-result-count" role="status">{{ $services->total() }} layanan {{ $search !== '' || $selectedDivision !== '' ? 'ditemukan' : 'tersedia di katalog' }}</p>
            <div class="service-card-grid">
                @forelse($services as $service)
                    <x-public-service-card :service="$service" :linked-lpj-ids="$linkedLpjIds" />
                @empty
                    <div class="service-portal-empty" data-portal-reveal><x-service-portal-art/><h3>{{ $search !== '' || $selectedDivision !== '' ? 'Layanan tidak ditemukan' : 'Belum ada layanan aktif' }}</h3><p>Coba kata kunci atau pilihan bagian lain.</p><a href="{{ route('public.services') }}">Tampilkan semua layanan</a></div>
                @endforelse
            </div>
            <div class="public-pagination">{{ $services->links() }}</div>
        </div>
        <p class="service-filter-loading" hidden role="status" data-service-loading><span></span>Memuat layanan&hellip;</p>
        <aside class="service-help"><x-sidebar-icon name="files"/><div><h2>Siapkan dokumen, ikuti prosesnya.</h2><p>LPJ terhubung diajukan dari proposal asal setelah tanggal selesai kegiatan diverifikasi Admin. Tenggat mengikuti kebijakan proposal; unggahan terlambat tetap dapat dikirim dan ditandai.</p></div><a href="{{ route('public.guide') }}">Baca panduan <span aria-hidden="true">&rarr;</span></a></aside>
    </section>
</div>
@endsection

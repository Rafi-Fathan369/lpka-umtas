@extends('public.layout')
@section('title', 'Beranda')
@section('content')
<section class="public-container grid items-center gap-10 py-12 lg:grid-cols-2 lg:py-16">
    <div><p class="public-eyebrow">Lembaga Pengembangan Kemahasiswaan dan Alumni</p><h1 class="mt-4 text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">{{ $site?->hero_title ?: 'Selamat Datang di LPKA UMTAS' }}</h1><p class="mt-6 max-w-xl text-base leading-relaxed text-zinc-600">{{ $site?->short_description ?? 'Layanan pengajuan, pembinaan kemahasiswaan, kewirausahaan, konseling, dan alumni UMTAS.' }}</p><div class="mt-7 flex flex-wrap gap-3"><a class="public-button public-button-primary" href="{{ route('public.services') }}">Ajukan Layanan</a><a class="public-button" href="{{ route('guest-submissions.tracking') }}">Cek Status Pengajuan</a></div></div>
    <figure>@if($site?->hero_image)<img src="{{ route('public.image', ['hero', 'institution']) }}" alt="{{ $site->hero_alt }}" width="900" height="700" fetchpriority="high" class="aspect-[9/7] w-full rounded-lg object-cover">@else<div class="flex aspect-[9/7] items-end border border-zinc-200 bg-zinc-100 p-7"><div><p class="text-lg font-medium">Dokumentasi kegiatan LPKA</p><p class="mt-2 text-sm text-zinc-600">Foto resmi kegiatan mahasiswa akan ditambahkan.</p></div></div>@endif<figcaption class="mt-3 text-xs text-zinc-600">Kemahasiswaan dan alumni UMTAS.</figcaption></figure>
</section>
@if($site?->hasPublishedGreeting())
<section class="public-container public-section" aria-labelledby="greeting-heading">
    <div class="public-section-heading"><h2 id="greeting-heading">Sambutan Kepala LPKA</h2></div>
    <div class="grid items-start gap-8 {{ $site->greeting_photo ? 'md:grid-cols-[12rem_1fr]' : '' }}">
        @if($site->greeting_photo)<img src="{{ route('public.image', ['greeting', 'institution']) }}" alt="{{ $site->greeting_photo_alt }}" width="240" height="300" loading="lazy" class="aspect-[4/5] w-48 rounded-lg object-cover">@endif
        <div class="max-w-3xl"><div class="whitespace-pre-line break-words leading-loose text-zinc-700">{{ $site->greeting_content }}</div><p class="mt-6 font-semibold">{{ $site->greeting_name }}</p><p class="mt-1 text-sm text-zinc-600">{{ $site->greeting_position }}</p></div>
    </div>
</section>
@endif
<section class="public-container public-section" aria-labelledby="ormawa-heading">
    <div class="public-section-heading"><div><p class="public-eyebrow">Organisasi kemahasiswaan</p><h2 id="ormawa-heading">ORMAWA UMTAS</h2></div><a href="{{ route('public.ormawas') }}" class="public-text-link">Lihat Semua ORMAWA</a></div>
    @include('public.ormawa-list', ['headingLevel' => 3])
</section>
<section class="public-container public-section" aria-labelledby="agenda-heading">
    <div class="public-section-heading"><div><p class="public-eyebrow">Jadwal kegiatan</p><h2 id="agenda-heading">Agenda LPKA</h2></div><a href="{{ route('public.agendas') }}" class="public-text-link">Lihat Semua Agenda</a></div>
    @forelse($agendas as $agenda)<div class="border-b border-zinc-200 py-4"><h3 class="font-semibold"><a href="{{ route('public.agenda', $agenda) }}">{{ $agenda->title }}</a></h3><p class="mt-2 text-sm text-zinc-600">@include('agendas.schedule')</p><p class="mt-1 text-sm text-zinc-600">{{ $agenda->category->label() }}@if($agenda->location) · {{ $agenda->location }}@endif</p></div>@empty<p class="text-sm text-zinc-600">Belum ada agenda publik yang akan datang.</p>@endforelse
</section>
<section class="public-container public-section"><div class="public-section-heading"><div><p class="public-eyebrow">Kegiatan & informasi</p><h2>Berita terbaru</h2></div><a href="{{ route('public.news') }}" class="public-text-link">Semua berita</a></div>@include('public.news-list')</section>
<section class="public-container public-section"><div class="public-section-heading"><h2>Portal UMTAS</h2><a class="public-text-link" href="{{ route('public.portal') }}">Semua portal</a></div>@forelse($links as $link)<a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer external" class="flex items-center justify-between border-b border-zinc-200 py-4"><span>{{ $link->name }}<span class="sr-only"> (buka di tab baru)</span></span><span aria-hidden="true">↗</span></a>@empty<p class="text-sm text-zinc-600">Tautan portal resmi sedang dilengkapi.</p>@endforelse</section>
@endsection

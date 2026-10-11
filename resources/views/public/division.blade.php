@extends('public.layout')
@section('title', $division->name)
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading :title="$division->name" :eyebrow="'Bagian '.$division->code" :description="$division->description ?: 'Informasi publik bagian sedang dilengkapi.'" />
    @if($division->duties)
        <section class="public-content-section" aria-labelledby="division-duties"><h2 id="division-duties">Tugas dan fungsi</h2><div class="public-prose">{{ $division->duties }}</div></section>
    @endif
    <section class="public-content-section" aria-labelledby="division-services">
        <div class="public-section-title"><h2 id="division-services">Layanan bagian</h2><a class="public-text-link" href="{{ route('public.services') }}">Semua layanan</a></div>
        <div class="public-list-grid">
            @forelse($services as $service)
                <x-public-list-row :href="route('public.service', $service->slug)" :title="$service->name" :description="$service->publicDescription()" :heading-level="3" />
            @empty<x-public-empty>Belum ada layanan aktif.</x-public-empty>@endforelse
        </div>
    </section>
    <section class="public-content-section" aria-labelledby="division-news">
        <h2 id="division-news">Berita bagian</h2>@include('public.news-list')
        <div class="public-pagination">{{ $posts->links() }}</div>
    </section>
</div>
@endsection

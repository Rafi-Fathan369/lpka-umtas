@extends('public.layout')
@section('title', $page->title)
@section('description', $page->meta_description ?? $site?->short_description ?? '')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">{{ $page->slug === 'panduan' ? 'Layanan' : 'Profil LPKA' }}</p><h1 class="public-page-title">{{ $page->title }}</h1><div class="mt-8 max-w-3xl whitespace-pre-line text-base leading-loose text-zinc-700">{{ $page->content ?: 'Informasi resmi sedang dilengkapi oleh pengelola LPKA.' }}</div>
@if($page->slug === 'struktur-organisasi')
    <figure class="mt-10 max-w-5xl">
        @if($site?->structure_image)
            <img src="{{ route('public.image', ['structure', 'institution']) }}" alt="{{ $site->structure_image_alt }}" class="h-auto w-full rounded-lg">
            <figcaption class="mt-4 whitespace-pre-line text-sm text-zinc-600">{{ $site->structure_image_alt }}</figcaption>
        @else
            <p class="border-t border-zinc-200 py-6 text-zinc-600">Gambar struktur organisasi resmi belum tersedia.</p>
        @endif
    </figure>
@endif
</div>
@endsection

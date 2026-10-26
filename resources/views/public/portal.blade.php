@extends('public.layout')
@section('title', 'Portal')
@section('content')
<x-public-page-banner :site="$site" title="Portal UMTAS" eyebrow="Akses sistem universitas" description="Tautan resmi ke sistem eksternal. Setiap tautan dibuka pada tab baru." />
<div class="public-container public-page-shell">
    <div class="public-list-grid">
        @forelse($links as $link)
            <x-public-list-row :href="$link->url" :title="$link->name" :description="$link->description" :meta="parse_url($link->url, PHP_URL_HOST)" external />
        @empty<x-public-empty>Tautan portal resmi sedang dilengkapi.</x-public-empty>@endforelse
    </div>
    <div class="public-pagination">{{ $links->links() }}</div>
</div>
@endsection

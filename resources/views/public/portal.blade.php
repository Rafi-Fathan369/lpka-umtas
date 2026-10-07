@extends('public.layout')
@section('title', 'Portal')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">Akses sistem universitas</p><h1 class="public-page-title">Portal UMTAS</h1><p class="mt-5 text-zinc-600">Tautan resmi ke sistem eksternal. Setiap tautan dibuka pada tab baru.</p><ul class="mt-8 max-w-4xl divide-y divide-zinc-200">@forelse($links as $link)<li class="py-5"><a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer external" class="flex items-center justify-between gap-5 text-lg font-medium"><span>{{ $link->name }}<span class="sr-only"> (buka di tab baru)</span></span><span aria-hidden="true">↗</span></a>@if($link->description)<p class="mt-2 text-sm leading-relaxed text-zinc-600">{{ $link->description }}</p>@endif</li>@empty<li class="py-5 text-zinc-600">Tautan portal resmi sedang dilengkapi.</li>@endforelse</ul><div class="mt-6">{{ $links->links() }}</div></div>
@endsection

@extends('public.layout')
@section('title', $page->title)
@section('description', $page->meta_description ?? $site?->short_description ?? '')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">{{ $page->slug === 'panduan' ? 'Layanan' : 'Profil LPKA' }}</p><h1 class="public-page-title">{{ $page->title }}</h1><div class="mt-8 max-w-3xl whitespace-pre-line text-base leading-loose text-zinc-700">{{ $page->content ?: 'Informasi resmi sedang dilengkapi oleh pengelola LPKA.' }}</div>@if($page->slug === 'struktur-organisasi')<div class="mt-10 max-w-4xl">@include('public.organization-tree', ['parentId' => '', 'visited' => []])</div>@endif</div>
@endsection

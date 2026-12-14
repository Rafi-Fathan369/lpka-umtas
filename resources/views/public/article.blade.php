@extends('public.layout')
@section('title', $post->title)
@section('description', $post->excerpt ?? $site?->short_description ?? '')
@section('content')
<x-public-page-banner :site="$site" :title="$post->title" :eyebrow="$post->category->name" :description="$post->excerpt" :back-url="route('public.news')" back-label="Berita" />
<article class="public-container public-page-shell">
    <div class="public-article">
        <p class="public-meta">Diterbitkan <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->format('d/m/Y') }}</time></p>
        <figure class="public-article-image"><x-public-media :reference="$post->thumbnail" kind="post" :identifier="$post->slug" :alt="$post->thumbnail_alt ?: $post->title" width="1000" height="667" /></figure>
        <div class="public-prose">{{ $post->content }}</div>
        <a class="public-button mt-8" href="{{ route('public.news') }}">Kembali ke berita</a>
    </div>
</article>
@endsection

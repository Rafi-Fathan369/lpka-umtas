@extends('public.layout')
@section('title', $post->title)
@section('description', $post->excerpt ?? $site?->short_description ?? '')
@section('content')
<article class="public-container py-12"><div class="max-w-4xl"><p class="public-eyebrow">{{ $post->category->name }} · <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->format('d/m/Y') }}</time></p><h1 class="public-page-title">{{ $post->title }}</h1>@if($post->excerpt)<p class="mt-6 text-lg leading-relaxed text-zinc-600">{{ $post->excerpt }}</p>@endif <figure class="mt-8"><x-public-media :reference="$post->thumbnail" kind="post" :identifier="$post->slug" :alt="$post->thumbnail_alt ?: $post->title" width="1000" height="667" class="aspect-[3/2] w-full rounded-lg object-cover" /></figure><p class="mt-8 whitespace-pre-line text-base leading-loose text-zinc-700">{{ $post->content }}</p><a class="public-text-link mt-10 inline-block" href="{{ route('public.news') }}">Kembali ke berita</a></div></article>
@endsection

@extends('public.layout')
@section('title', 'Berita')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">Kegiatan & informasi LPKA</p><h1 class="public-page-title">Berita</h1><form method="GET" class="my-8 flex flex-wrap items-end gap-3"><div><label for="news-category" class="mb-2 block text-sm">Kategori</label><select id="news-category" name="kategori" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>@endforeach</select></div><button class="public-button" type="submit">Tampilkan</button></form><h2 class="sr-only">Daftar berita</h2>@include('public.news-list')<div class="mt-8">{{ $posts->links() }}</div></div>
@endsection

@extends('public.layout')
@section('title', 'Berita')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Berita" eyebrow="Kegiatan & informasi LPKA" />
    <form method="GET" class="public-filter">
        <div><label for="news-category">Kategori</label><select id="news-category" name="kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>@endforeach</select></div>
        <button class="public-button" type="submit">Tampilkan</button>
    </form>
    <h2 class="sr-only">Daftar berita</h2>@include('public.news-list')
    <div class="public-pagination">{{ $posts->links() }}</div>
</div>
@endsection

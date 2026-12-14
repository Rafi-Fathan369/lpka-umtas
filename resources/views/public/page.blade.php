@extends('public.layout')
@section('title', $page->title)
@section('description', $page->meta_description ?? $site?->short_description ?? '')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading :title="$page->title" :eyebrow="$page->slug === 'panduan' ? 'Layanan' : 'Profil LPKA'" />
    <div class="public-prose">{{ $page->content ?: 'Informasi resmi sedang dilengkapi oleh pengelola LPKA.' }}</div>
    @if($page->slug === 'struktur-organisasi')
        @php($structurePath = app(\App\Services\PublicWebsite\PublicMedia::class)->path($site?->structure_image))
        <figure class="public-structure">
            @if($structurePath !== null)
                @php($dimensions = getimagesize(\Illuminate\Support\Facades\Storage::disk('public_media')->path($structurePath)))
                <a href="{{ route('public.image', ['structure', 'institution']) }}" target="_blank" rel="noopener noreferrer" aria-label="Buka gambar struktur organisasi ukuran penuh">
                    <img src="{{ route('public.image', ['structure', 'institution']) }}" alt="{{ $site->structure_image_alt }}" width="{{ $dimensions[0] }}" height="{{ $dimensions[1] }}" loading="lazy" class="public-structure-image">
                </a>
                <figcaption>{{ $site->structure_image_alt }} <span>Buka gambar untuk melihat ukuran penuh.</span></figcaption>
            @else
                @if(isset($members) && $members->isNotEmpty())
                    <section aria-label="Bagan internal LPKA">
                        @include('public.organization-tree', ['parentId' => null, 'visited' => []])
                    </section>
                @endif
                <x-public-empty>Gambar struktur organisasi resmi belum tersedia.</x-public-empty>
            @endif
        </figure>
    @endif
</div>
@endsection

@extends('public.layout')
@section('title', $ormawa->name)
@section('content')
<article class="public-container py-12">
    <a href="{{ route('public.ormawas', ['kategori' => $ormawa->category->value]) }}" class="public-text-link">{{ $ormawa->category->label() }}</a>
    <div class="mt-8 flex flex-wrap items-start gap-8">
        <x-public-media :reference="$ormawa->logo" kind="ormawa" :identifier="$ormawa->slug" :alt="$ormawa->logo_alt ?: $ormawa->name" width="160" height="160" class="size-40 object-contain" />
        <div><h1 class="public-page-title">{{ $ormawa->name }}</h1>@if($ormawa->abbreviation)<p class="mt-4 text-lg text-zinc-600">{{ $ormawa->abbreviation }}</p>@endif</div>
    </div>
    @if($ormawa->description)<div class="mt-8 max-w-3xl whitespace-pre-line break-words leading-loose text-zinc-700">{{ $ormawa->description }}</div>@endif
    @if($ormawa->publicInstagramUrl())<a href="{{ $ormawa->publicInstagramUrl() }}" target="_blank" rel="noopener noreferrer" class="public-text-link mt-7 inline-block">Instagram {{ $ormawa->abbreviation ?: $ormawa->name }}<span class="sr-only"> (buka di tab baru)</span></a>@endif
</article>
@endsection

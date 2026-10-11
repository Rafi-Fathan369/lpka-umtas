@extends('public.layout')
@section('title', $ormawa->name)
@section('content')
<article class="public-container public-page-shell">
    <div class="public-organization-heading">
        <x-public-media :reference="$ormawa->logo" kind="ormawa" :identifier="$ormawa->slug" :alt="$ormawa->logo_alt ?: $ormawa->name" width="160" height="160" class="public-organization-detail-logo" />
        <x-public-page-heading :title="$ormawa->name" :eyebrow="$ormawa->category->label()" :description="$ormawa->abbreviation" :back-url="route('public.ormawas', ['kategori' => $ormawa->category->value])" :back-label="$ormawa->category->label()" />
    </div>
    @if($ormawa->description)<div class="public-prose">{{ $ormawa->description }}</div>@endif
    @if($ormawa->publicInstagramUrl())<a href="{{ $ormawa->publicInstagramUrl() }}" target="_blank" rel="noopener noreferrer" class="public-button mt-6">Instagram {{ $ormawa->abbreviation ?: $ormawa->name }}<span class="sr-only"> (buka di tab baru)</span></a>@endif
</article>
@endsection

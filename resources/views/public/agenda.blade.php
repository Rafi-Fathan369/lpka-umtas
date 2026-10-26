@extends('public.layout')
@section('title', $agenda->title)
@section('content')
<x-public-page-banner :site="$site" :title="$agenda->title" :eyebrow="$agenda->category->label()" :back-url="route('public.agendas')" back-label="Semua Agenda" />
<article class="public-container public-page-shell">
    <dl class="public-details"><div><dt>Jadwal (WIB)</dt><dd>@include('agendas.schedule')</dd></div>@if($agenda->location)<div><dt>Lokasi</dt><dd>{{ $agenda->location }}</dd></div>@endif</dl>
    @if($agenda->description)<div class="public-prose">{{ $agenda->description }}</div>@endif
    @if($agenda->attachment_is_public && $agenda->currentFile)<a class="public-button mt-6" href="{{ route('public.agenda-attachment', $agenda) }}">Unduh lampiran PDF</a>@endif
</article>
@endsection

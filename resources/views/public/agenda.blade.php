@extends('public.layout')
@section('title', $agenda->title)
@section('content')
<article class="public-container space-y-6 py-10">
    <a href="{{ route('public.agendas') }}" class="public-text-link">Semua Agenda</a>
    <h1 class="max-w-4xl text-3xl font-semibold">{{ $agenda->title }}</h1><p>{{ $agenda->category->label() }}</p>
    <p class="text-zinc-600">@include('agendas.schedule')</p>@if($agenda->location)<p>Lokasi: {{ $agenda->location }}</p>@endif
    @if($agenda->description)<div class="max-w-4xl whitespace-pre-line break-words leading-loose">{{ $agenda->description }}</div>@endif
    @if($agenda->attachment_is_public && $agenda->currentFile)<a class="public-button" href="{{ route('public.agenda-attachment', $agenda) }}">Unduh lampiran PDF</a>@endif
</article>
@endsection

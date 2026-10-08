@extends('public.layout')
@section('title', 'Agenda LPKA')
@section('content')
<div class="public-container space-y-8 py-10">
    <h1 class="text-3xl font-semibold">Agenda LPKA</h1><p class="text-zinc-600">Kegiatan dan jadwal publik LPKA UMTAS.</p>
    @include('service-master.feedback')
    @include('agendas.filters', ['internal' => false])
    @include('agendas.calendar', ['internal' => false])
    @include('agendas.list', ['internal' => false])
</div>
@endsection

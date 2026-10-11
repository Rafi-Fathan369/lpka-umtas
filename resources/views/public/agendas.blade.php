@extends('public.layout')
@section('title', 'Agenda LPKA')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Agenda LPKA" eyebrow="Jadwal kegiatan" description="Kegiatan dan jadwal publik LPKA UMTAS." />
    @include('service-master.feedback')
    <div class="public-calendar-filter">@include('agendas.filters', ['internal' => false])</div>
    <div class="public-calendar">@include('agendas.calendar', ['internal' => false])</div>
    @include('public.agenda-list')
</div>
@endsection

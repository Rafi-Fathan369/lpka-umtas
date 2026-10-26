@extends('public.layout')
@section('title', 'Agenda LPKA')
@section('content')
<x-public-page-banner :site="$site" title="Agenda LPKA" eyebrow="Jadwal kegiatan" description="Kegiatan dan jadwal publik LPKA UMTAS." />
<div class="public-container public-page-shell">
    @include('service-master.feedback')
    <div class="public-calendar-filter">@include('agendas.filters', ['internal' => false])</div>
    <div class="public-calendar">@include('agendas.calendar', ['internal' => false])</div>
    @include('public.agenda-list')
</div>
@endsection

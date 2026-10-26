@extends('public.layout')
@section('title', 'Beranda')
@section('content')
<div class="public-home home-focused">
    @include('public.home.hero')
    <div class="public-container home-welcome-band">
        @include('public.home.greeting')
    </div>
    <div class="public-container home-news-band">
        @include('public.home.news')
    </div>
    <div class="home-calendar-band">
        <div class="public-container">@include('public.home.agenda')</div>
    </div>
    <div class="public-container home-achievement-band">
        @include('public.home.achievements')
    </div>
</div>
@endsection

@extends('public.layout')
@section('title', 'Beranda')
@section('content')
<div class="public-home">
    @include('public.home.hero')
    <div class="public-container home-editorial-band">
        @include('public.home.greeting')
        @include('public.home.agenda')
    </div>
    <div class="home-highlights-band">
        <div class="public-container home-highlights-grid">
            @include('public.home.news')
            @include('public.home.organizations')
        </div>
    </div>
</div>
@endsection

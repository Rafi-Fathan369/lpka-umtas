@extends('public.layout')
@section('title', 'Sambutan Kepala LPKA')
@section('content')
<div class="public-container public-page-shell greeting-detail">
    <x-public-page-heading title="Sambutan Kepala LPKA" eyebrow="LPKA UMTAS" />
    <article class="greeting-detail-layout">
        <aside>
            @if(app(\App\Services\PublicWebsite\PublicMedia::class)->path($greeting->greeting_photo) !== null)
                <img src="{{ route('public.image', ['greeting', 'institution']) }}" alt="{{ $greeting->greeting_photo_alt ?: $greeting->greeting_name }}" width="300" height="375" class="greeting-detail-photo">
            @endif
            <h2>{{ $greeting->greeting_name }}</h2><p>{{ $greeting->greeting_position }}</p>
        </aside>
        <div class="public-prose">{{ $greeting->greeting_content }}</div>
    </article>
    <a class="public-text-link" href="{{ route('home') }}">Kembali ke beranda</a>
</div>
@endsection

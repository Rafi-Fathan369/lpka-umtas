@extends('public.layout')
@section('title', 'FAQ')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Pertanyaan yang sering diajukan" eyebrow="Layanan LPKA" />
    <div class="public-faq">
        @forelse($faqs as $faq)
            <details><summary>{{ $faq->question }}</summary><div class="public-prose">{{ $faq->answer }}</div></details>
        @empty<x-public-empty>Informasi pertanyaan umum sedang dilengkapi.</x-public-empty>@endforelse
    </div>
    <div class="public-pagination">{{ $faqs->links() }}</div>
    <a href="{{ route('ai.public') }}" class="public-text-link">Asisten informasi dan rekomendasi layanan</a>
</div>
@endsection

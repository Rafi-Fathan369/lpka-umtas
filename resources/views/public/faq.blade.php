@extends('public.layout')
@section('title', 'FAQ')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">Layanan LPKA</p><h1 class="public-page-title">Pertanyaan yang sering diajukan</h1><div class="mt-8 max-w-3xl">@forelse($faqs as $faq)<details class="border-b border-zinc-200 py-5"><summary class="cursor-pointer font-medium">{{ $faq->question }}</summary><p class="mt-4 whitespace-pre-line leading-relaxed text-zinc-600">{{ $faq->answer }}</p></details>@empty<p class="text-zinc-600">Informasi pertanyaan umum sedang dilengkapi.</p>@endforelse</div><div class="mt-6">{{ $faqs->links() }}</div></div>
<div class="public-container pb-8"><a href="{{ route('ai.public') }}" class="text-sm underline">Asisten informasi dan rekomendasi layanan</a></div>
@endsection

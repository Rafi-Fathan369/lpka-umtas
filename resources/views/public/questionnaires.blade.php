@extends('public.layout')
@section('title', 'Kuesioner')
@section('description', 'Kuesioner aktif LPKA Universitas Muhammadiyah Tasikmalaya.')
@section('content')
<div class="public-container py-12">
    <p class="public-eyebrow">Masukan & evaluasi layanan</p>
    <h1 class="public-page-title">Kuesioner</h1>
    <p class="mt-5 max-w-2xl text-zinc-600">Pilih kuesioner yang tersedia. Kuesioner dengan akses akun memerlukan login.</p>
    <h2 class="sr-only">Kuesioner tersedia</h2>
    <div class="mt-8 divide-y divide-zinc-200 border-y border-zinc-200">
        @forelse($questionnaires as $questionnaire)
            <article class="py-6">
                <h3 class="text-xl font-medium"><a class="public-text-link text-xl" href="{{ route('public.questionnaire', $questionnaire->slug) }}">{{ $questionnaire->title }}</a></h3>
                @if($questionnaire->description)<p class="mt-3 max-w-3xl text-sm leading-relaxed text-zinc-600">{{ \Illuminate\Support\Str::limit($questionnaire->description, 250) }}</p>@endif
                <p class="mt-3 text-xs text-zinc-600">{{ $questionnaire->access_type === 'PUBLIC' ? 'Terbuka untuk umum' : 'Memerlukan login' }}@if($questionnaire->ends_at) · Sampai {{ $questionnaire->ends_at->format('d/m/Y H:i') }}@endif</p>
            </article>
        @empty
            <p class="py-8 text-zinc-600">Belum ada kuesioner yang tersedia saat ini.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $questionnaires->links() }}</div>
</div>
@endsection

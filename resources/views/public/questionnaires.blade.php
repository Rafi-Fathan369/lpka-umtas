@extends('public.layout')
@section('title', 'Kuesioner')
@section('description', 'Kuesioner aktif LPKA Universitas Muhammadiyah Tasikmalaya.')
@section('content')
<x-public-page-banner :site="$site" title="Kuesioner" eyebrow="Masukan & evaluasi layanan" description="Pilih kuesioner yang tersedia. Kuesioner dengan akses akun memerlukan login." />
<div class="public-container public-page-shell">
    <h2 class="sr-only">Kuesioner tersedia</h2>
    <div class="public-list-grid">
        @forelse($questionnaires as $questionnaire)
            <x-public-list-row :href="route('public.questionnaire', $questionnaire->slug)" :title="$questionnaire->title" :description="\Illuminate\Support\Str::limit($questionnaire->description ?? '', 250)" :meta="($questionnaire->access_type === 'PUBLIC' ? 'Terbuka untuk umum' : 'Memerlukan login').($questionnaire->ends_at ? ' · Sampai '.$questionnaire->ends_at->format('d/m/Y H:i') : '')" :heading-level="3" />
        @empty
            <x-public-empty>Belum ada kuesioner yang tersedia saat ini.</x-public-empty>
        @endforelse
    </div>
    <div class="public-pagination">{{ $questionnaires->links() }}</div>
</div>
@endsection

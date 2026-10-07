@extends('public.layout')
@section('title', 'Jawaban terkirim')
@section('content')
<div class="public-container py-16"><div class="max-w-2xl"><p class="public-eyebrow">Kuesioner LPKA</p><h1 class="public-page-title">Jawaban berhasil dikirim</h1><p class="mt-5 text-zinc-600">Terima kasih telah mengisi {{ $title }}. Jawaban Anda telah tersimpan.</p><a class="public-text-link mt-8 inline-block" href="{{ route('public.questionnaires') }}">Kembali ke daftar kuesioner</a></div></div>
@endsection

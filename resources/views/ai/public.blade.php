@extends('public.layout')
@section('title', 'Asisten informasi LPKA')
@section('content')
<div class="public-container py-12"><p class="public-eyebrow">Informasi layanan</p><h1 class="public-page-title">Asisten informasi LPKA</h1><p class="mt-4 max-w-2xl text-sm">Bantuan berdasarkan sumber publik yang disetujui. Saat AI tidak tersedia, pencarian kata kunci menampilkan kutipan sumber. Data pengajuan dan data pribadi tidak digunakan.</p>
@include('ai.prompt', ['answerRoute' => route('ai.public.answer')])
@include('ai.result')
</div>
@endsection

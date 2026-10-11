@extends('public.layout')
@section('title', 'Asisten informasi LPKA')
@section('content')
<div class="public-container public-page-shell"><x-public-page-heading title="Asisten informasi LPKA" eyebrow="Informasi layanan" description="Bantuan berdasarkan sumber publik yang disetujui. Saat AI tidak tersedia, pencarian kata kunci menampilkan kutipan sumber. Data pengajuan dan data pribadi tidak digunakan." />
@include('ai.prompt', ['answerRoute' => route('ai.public.answer')])
@include('ai.result')
</div>
@endsection

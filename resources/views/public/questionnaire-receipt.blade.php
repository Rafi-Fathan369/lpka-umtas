@extends('public.layout')
@section('title', 'Jawaban terkirim')
@section('content')
<div class="public-container public-page-shell"><div class="max-w-2xl"><x-public-page-heading title="Jawaban berhasil dikirim" eyebrow="Kuesioner LPKA" :description="'Terima kasih telah mengisi '.$title.'. Jawaban Anda telah tersimpan.'" /><a class="public-button" href="{{ route('public.questionnaires') }}">Kembali ke daftar kuesioner</a></div></div>
@endsection

@extends('public.layout')
@section('title', 'Asisten informasi LPKA')
@section('content')
<div class="public-container public-page-shell ai-entry-page"><x-public-page-heading title="Tanya LPKA" eyebrow="Bantuan layanan" description="Asisten tersedia melalui tombol mengambang di kanan bawah. Tanyakan persyaratan, panduan, atau layanan yang Anda perlukan sambil menjelajahi website." />
@isset($result)
    @include('ai.workspace', ['answerRoute' => route('ai.public.answer')])
@else
    <p class="ai-entry-note">Panel tanya jawab akan terbuka di sudut layar. Anda juga dapat menghubungi Admin melalui WhatsApp.</p>
    <noscript>@include('ai.workspace', ['answerRoute' => route('ai.public.answer')])</noscript>
@endisset
</div>
@endsection

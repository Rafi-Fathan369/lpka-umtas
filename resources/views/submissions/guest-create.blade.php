@extends('submissions.guest-layout')
@section('title', 'Pengajuan tanpa login')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Pengajuan tanpa login" eyebrow="Layanan LPKA" description="Pilih layanan yang menerima pengajuan tamu. Simpan kode pelacakan setelah pengajuan dikirim." :back-url="route('public.services')" back-label="Layanan" />
    @include('submissions.form')
</div>
@endsection

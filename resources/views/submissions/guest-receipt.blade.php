@extends('submissions.guest-layout')
@section('title', 'Bukti pengajuan')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Bukti pengajuan" eyebrow="Layanan LPKA" />
    @if(session('tracking_code'))<p>Pengajuan telah dikirim. Simpan kode berikut untuk memeriksa status menggunakan email atau NIM.</p><p class="public-receipt-code">{{ session('tracking_code') }}</p>@else<p>Gunakan kode pelacakan yang Anda simpan saat pengajuan dikirim.</p>@endif
    <a href="{{ route('guest-submissions.tracking') }}" class="public-button public-button-primary">Cek status pengajuan</a>
</div>
@endsection

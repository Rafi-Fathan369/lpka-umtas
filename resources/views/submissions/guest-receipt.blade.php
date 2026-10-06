@extends('submissions.guest-layout')
@section('content')
    <h1 class="text-2xl font-semibold">Bukti pengajuan</h1>
    @if (session('tracking_code'))<p class="text-sm">Pengajuan telah dikirim. Simpan kode berikut untuk memeriksa status menggunakan email atau NIM.</p><p class="break-all border-y border-zinc-300 py-5 font-mono text-lg dark:border-zinc-600">{{ session('tracking_code') }}</p>@else<p class="text-sm">Gunakan kode pelacakan yang Anda simpan saat pengajuan dikirim.</p>@endif
    <a href="{{ route('guest-submissions.tracking') }}" class="inline-block text-sm underline">Cek status pengajuan</a>
@endsection

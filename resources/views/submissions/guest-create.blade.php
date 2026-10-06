@extends('submissions.guest-layout')
@section('content')
    <header><h1 class="text-2xl font-semibold">Pengajuan tanpa login</h1><p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Pilih layanan yang menerima pengajuan tamu. Simpan kode pelacakan setelah pengajuan dikirim.</p></header>
    @include('submissions.form')
@endsection

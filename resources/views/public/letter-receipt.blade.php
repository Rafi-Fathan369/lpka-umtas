@extends('public.layout')
@section('title', 'Tanda Terima Surat')
@section('content')
<div class="public-container py-12"><h1 class="public-page-title">Surat berhasil dikirim.</h1><p class="mt-6">Simpan nomor tracking dan kunci tanda terima berikut untuk memeriksa status. Kunci hanya ditampilkan pada tanda terima ini.</p><dl class="mt-6 max-w-3xl space-y-4 border-y border-zinc-200 py-6"><div><dt class="text-sm text-zinc-600">Nomor Tracking</dt><dd class="mt-2 break-all font-mono">{{ $receipt['tracking_code'] }}</dd></div><div><dt class="text-sm text-zinc-600">Kunci tanda terima</dt><dd class="mt-2 break-all font-mono">{{ $receipt['receipt_secret'] }}</dd></div><div><dt class="text-sm text-zinc-600">Diterima</dt><dd>{{ \Carbon\CarbonImmutable::parse($receipt['received_at'])->format('d/m/Y H:i') }}</dd></div></dl><a class="public-button public-button-primary mt-6" href="{{ route('public.letter-tracking') }}">Cek Status Surat</a></div>
@endsection

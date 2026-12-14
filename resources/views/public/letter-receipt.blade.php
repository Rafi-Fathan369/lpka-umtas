@extends('public.layout')
@section('title', 'Tanda Terima Surat')
@section('content')
<div class="public-container public-page-shell"><x-public-page-heading title="Surat berhasil dikirim." eyebrow="Tanda terima surat" description="Simpan nomor tracking dan kunci tanda terima berikut untuk memeriksa status. Kunci hanya ditampilkan pada tanda terima ini." /><dl class="public-details max-w-3xl border-y border-zinc-200 py-6"><div><dt>Nomor Tracking</dt><dd class="break-all font-mono">{{ $receipt['tracking_code'] }}</dd></div><div><dt>Kunci tanda terima</dt><dd class="break-all font-mono">{{ $receipt['receipt_secret'] }}</dd></div><div><dt>Diterima</dt><dd>{{ \Carbon\CarbonImmutable::parse($receipt['received_at'])->format('d/m/Y H:i') }}</dd></div></dl><a class="public-button public-button-primary" href="{{ route('public.letter-tracking') }}">Cek Status Surat</a></div>
@endsection

@extends('public.layout')
@section('title', 'Cek Status')
@section('content')
<div class="public-container public-page-shell"><x-public-page-heading title="Cek Status" eyebrow="Persuratan" description="Masukkan nomor tracking dan kunci dari tanda terima surat Anda." />
@include('public.tracking-navigation', ['mode' => 'letter'])
@include('service-master.feedback')
<form action="{{ route('public.letter-track') }}" method="POST" class="public-form mt-8 max-w-2xl space-y-5">@csrf
<div><label for="track-code" class="mb-2 block text-sm">Nomor Tracking</label><input id="track-code" name="tracking_code" required maxlength="40" class="w-full rounded-md border border-zinc-300 px-3 py-2"></div>
<div><label for="track-secret" class="mb-2 block text-sm">Kunci tanda terima</label><input id="track-secret" name="receipt_secret" type="password" autocomplete="off" required maxlength="64" class="w-full rounded-md border border-zinc-300 px-3 py-2"></div>
<button class="public-button public-button-primary" type="submit">Periksa Status</button></form>
@if($result)<dl class="mt-8 space-y-4 border-y border-zinc-200 py-6"><div><dt class="text-sm text-zinc-600">Nomor Tracking</dt><dd class="break-all font-mono">{{ $result['tracking_code'] }}</dd></div><div><dt class="text-sm text-zinc-600">Diterima</dt><dd>{{ $result['received_at']?->format('d/m/Y H:i') }}</dd></div><div><dt class="text-sm text-zinc-600">Status</dt><dd class="font-semibold">{{ $result['status'] }}</dd></div></dl>@endif
</div>
@endsection

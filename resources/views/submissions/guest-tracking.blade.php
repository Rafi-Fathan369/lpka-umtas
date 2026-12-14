@extends('public.layout')
@section('title', 'Cek Status')
@section('content')
    <div class="public-container public-page-shell">
    <x-public-page-heading title="Cek Status" eyebrow="Pengajuan layanan" description="Masukkan kode pelacakan dan email atau NIM yang digunakan saat mengajukan layanan." />
    @include('public.tracking-navigation', ['mode' => 'service'])
    @include('service-master.feedback')
    <form method="POST" action="{{ route('guest-submissions.track') }}" class="public-form space-y-4">@csrf<flux:input name="tracking_code" label="Kode pelacakan" :value="old('tracking_code')" required maxlength="48" /><div class="grid gap-4 sm:grid-cols-2"><flux:input type="email" name="email" label="Email" :value="old('email')" maxlength="255" /><flux:input name="nim" label="NIM" :value="old('nim')" maxlength="50" /></div><flux:button type="submit" variant="primary">Periksa status</flux:button></form>
    @if ($result)
        <section class="space-y-3 border-t border-zinc-300 pt-6 dark:border-zinc-600"><h2 class="text-lg font-semibold">Status pengajuan</h2><p class="break-all text-sm">{{ $result['tracking_code'] }}</p><p class="font-medium">@include('submissions.status', ['status' => $result['status']])</p>@if ($result['submitted_at'])<p class="text-sm">Dikirim {{ $result['submitted_at']->format('d/m/Y H:i') }}</p>@endif
            @isset($result['service_name'])<p class="text-sm">{{ $result['service_name'] }}</p><h3 class="pt-3 font-semibold">Catatan untuk pemohon</h3>@forelse ($result['comments'] as $comment)<p class="whitespace-pre-wrap text-sm">{{ $comment->body }}</p>@empty<p class="text-sm">Belum ada catatan.</p>@endforelse<h3 class="pt-3 font-semibold">Riwayat</h3><ol class="divide-y divide-zinc-200 text-sm">@foreach ($result['history'] as $event)<li class="py-2">{{ ['CREATED' => 'Pengajuan dibuat', 'SUBMITTED' => 'Pengajuan dikirim', 'FILE_UPLOADED' => 'Dokumen diunggah'][$event->action] ?? $event->action }} · {{ $event->created_at->format('d/m/Y H:i') }}</li>@endforeach</ol>@endisset
        </section>
    @endif
    </div>
@endsection

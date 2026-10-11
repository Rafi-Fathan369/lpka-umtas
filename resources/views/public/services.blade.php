@extends('public.layout')
@section('title', 'Layanan')
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading title="Ajukan layanan" eyebrow="Layanan LPKA" description="Pilih layanan sesuai kebutuhan. Periksa persyaratan dokumen dan jalur pengajuan yang tersedia sebelum mengirim." />
    <div class="public-service-grid">
        @forelse($services as $service)
        @php($ready = app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service))
        <article class="public-service-row">
            <p class="text-xs text-zinc-600">{{ $service->division?->name ?? 'LPKA / tingkat lembaga' }}</p><h2 class="mt-2 text-xl font-medium"><a href="{{ route('public.service', $service->slug) }}">{{ $service->name }}</a></h2>
            @if($service->publicDescription())<p class="mt-3 text-sm leading-relaxed text-zinc-600">{{ $service->publicDescription() }}</p>@else<p class="mt-3 text-sm text-zinc-600">Informasi layanan sedang dilengkapi oleh LPKA.</p>@endif
            <p class="mt-4 text-sm">@if(! $ready)Layanan belum siap menerima pengajuan.@elseif($service->acceptsInternalSubmissions()){{ $service->required_documents_count }} dokumen wajib · {{ $service->allow_guest ? 'Pengajuan tamu tersedia' : 'Memerlukan akun mahasiswa' }}@else{{ $service->submission_method->label() }}@endif</p>
            @if($ready && $service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE)
                <a href="{{ route('public.letter-create') }}" class="public-text-link mt-4 inline-block">Kirim Surat</a>
            @elseif($ready && $service->externalSubmissionUrl())
                <a href="{{ $service->externalSubmissionUrl() }}" target="_blank" rel="noopener noreferrer" class="public-text-link mt-4 inline-block">{{ $service->external_cta_label ?: 'Isi formulir' }}</a>
            @else
                <a href="{{ route('public.service', $service->slug) }}" class="public-text-link mt-4 inline-block">{{ $ready ? 'Persyaratan & pengajuan' : 'Informasi layanan' }}</a>
            @endif
        </article>
        @empty<x-public-empty>Belum ada layanan aktif yang tersedia.</x-public-empty>@endforelse
    </div>
    <div class="public-pagination">{{ $services->links() }}</div>
</div>
@endsection

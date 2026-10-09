@extends('public.layout')
@section('title', 'Layanan')
@section('content')
<div class="public-container py-12">
    <p class="public-eyebrow">Layanan LPKA</p><h1 class="public-page-title">Ajukan layanan</h1>
    <p class="mt-5 max-w-3xl leading-relaxed text-zinc-600">Pilih layanan sesuai kebutuhan. Periksa persyaratan dokumen dan jalur pengajuan yang tersedia sebelum mengirim.</p>
    <div class="mt-9 grid gap-x-10 md:grid-cols-2">
        @forelse($services as $service)
        @php($ready = app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service))
        <article class="border-t border-zinc-200 py-6">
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
        @empty<p class="py-5 text-zinc-600">Belum ada layanan aktif yang tersedia.</p>@endforelse
    </div>
    {{ $services->links() }}
</div>
@endsection

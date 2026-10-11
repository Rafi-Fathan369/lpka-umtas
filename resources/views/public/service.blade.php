@extends('public.layout')
@section('title', $service->name)
@section('content')
<div class="public-container public-page-shell">
    <x-public-page-heading :title="$service->name" :eyebrow="$service->division?->name ?? 'LPKA / tingkat lembaga'" :description="$service->publicDescription() ?: 'Informasi layanan sedang dilengkapi oleh LPKA.'" :back-url="route('public.services')" back-label="Layanan" />
    <dl class="public-details">
        <div><dt>Jalur pengajuan</dt><dd>{{ $service->submission_method->label() }}</dd></div>
        <div><dt>Pemohon</dt><dd>@if($service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE)Pengiriman surat tanpa login.@elseif($service->acceptsInternalSubmissions())Akun mahasiswa.@if($service->allow_guest) Pengajuan tamu tersedia.@endif @elseMengikuti ketentuan formulir eksternal.@endif</dd></div>
    </dl>
    <div class="mt-7 flex flex-wrap gap-3">
        @if(! app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service))
            <p class="text-sm text-zinc-600">{{ $service->acceptsInternalSubmissions() ? 'Layanan belum siap menerima pengajuan. Hubungi pengelola layanan.' : 'Formulir eksternal belum tersedia. Hubungi pengelola layanan.' }}</p>
        @elseif($service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE)
            <a class="public-button public-button-primary" href="{{ route('public.letter-create') }}">Kirim Surat</a>
        @elseif($service->acceptsInternalSubmissions())
            @can('create', \App\Models\Submission::class)
                <a class="public-button public-button-primary" href="{{ route('submissions.create', ['service_type_id' => $service->id]) }}">Ajukan sebagai mahasiswa</a>
            @else
                @guest
                    <a class="public-button public-button-primary" href="{{ route('submissions.create', ['service_type_id' => $service->id]) }}">Login untuk mengajukan</a>
                @else
                    <a class="public-button" href="{{ route('dashboard') }}">Buka dashboard</a>
                @endguest
            @endcan
            @if($service->allow_guest && auth()->guest())
                <a class="public-button" href="{{ route('guest-submissions.create', ['service_type_id' => $service->id]) }}">Ajukan sebagai tamu</a>
            @endif
        @elseif($service->externalSubmissionUrl())
            <a class="public-button public-button-primary" href="{{ $service->externalSubmissionUrl() }}" target="_blank" rel="noopener noreferrer">{{ $service->external_cta_label ?: 'Isi formulir' }}<span class="sr-only"> (buka di tab baru)</span></a>
        @else
            <p class="text-sm text-zinc-600">Formulir eksternal belum tersedia. Hubungi pengelola layanan.</p>
        @endif
    </div>
    @unless($service->acceptsInternalSubmissions())
        <p class="mt-5 max-w-3xl text-sm text-zinc-600">Pengajuan menggunakan formulir eksternal. Respons formulir tersebut tidak memperoleh kode pelacakan atau persetujuan melalui sistem LPKA.</p>
    @endunless
    @if($service->is_confidential)<p class="mt-5 max-w-3xl text-sm text-zinc-600">Layanan ini menerapkan pembatasan akses untuk menjaga kerahasiaan informasi pemohon.</p>@endif
    @if($service->acceptsInternalSubmissions())
        <section class="public-content-section" aria-labelledby="requirements-heading">
            <h2 id="requirements-heading">Persyaratan dokumen</h2>
            @forelse($service->requirements as $requirement)
                <article class="public-requirement">
                    <h3>{{ $requirement->name }}</h3>
                    @if($requirement->description)<p>{{ $requirement->description }}</p>@endif
                    <dl>
                        <div><dt>Ketentuan</dt><dd>{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</dd></div>
                        <div><dt>Jenis berkas</dt><dd>{{ strtoupper(implode(', ', $requirement->allowed_extensions)) }}</dd></div>
                        <div><dt>Batas ukuran</dt><dd>{{ $requirement->max_size_mb }} MB</dd></div>
                    </dl>
                </article>
            @empty<x-public-empty>Layanan ini tidak meminta dokumen pada formulir pengajuan.</x-public-empty>@endforelse
            <a class="public-text-link mt-5 inline-block" href="{{ route('public.guide') }}">Baca panduan pengajuan</a>
        </section>
    @endif
</div>
@endsection

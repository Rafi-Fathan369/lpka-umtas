@extends('public.layout')
@section('title', $service->name)
@section('content')
<div class="public-container py-12">
    <p class="public-eyebrow">{{ $service->division?->name ?? 'LPKA / tingkat lembaga' }}</p>
    <h1 class="public-page-title">{{ $service->name }}</h1>
    @if($service->publicDescription())<p class="mt-6 max-w-3xl whitespace-pre-line leading-loose text-zinc-700">{{ $service->publicDescription() }}</p>@else<p class="mt-3 text-sm text-zinc-600">Informasi layanan sedang dilengkapi oleh LPKA.</p>@endif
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
        <section class="mt-12">
            <h2 class="text-2xl font-medium">Persyaratan dokumen</h2>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b border-zinc-300"><th class="py-3">Dokumen</th><th class="px-4">Ketentuan</th><th class="px-4">Jenis berkas</th><th class="px-4">Batas ukuran</th></tr></thead>
                    <tbody>
                        @forelse($service->requirements as $requirement)
                            <tr class="border-b border-zinc-200"><td class="py-4"><p class="font-medium">{{ $requirement->name }}</p>@if($requirement->description)<p class="mt-1 text-zinc-600">{{ $requirement->description }}</p>@endif</td><td class="px-4">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</td><td class="px-4">{{ strtoupper(implode(', ', $requirement->allowed_extensions)) }}</td><td class="whitespace-nowrap px-4">{{ $requirement->max_size_mb }} MB</td></tr>
                        @empty
                            <tr><td colspan="4" class="py-5 text-zinc-600">Layanan ini tidak meminta dokumen pada formulir pengajuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <a class="public-text-link mt-5 inline-block" href="{{ route('public.guide') }}">Baca panduan pengajuan</a>
        </section>
    @endif
</div>
@endsection

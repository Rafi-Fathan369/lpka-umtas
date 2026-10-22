@extends('public.layout')
@section('title', $service->name)
@section('content')
@php
    $presentation = app(\App\Services\PublicWebsite\PublicServicePresentation::class)->describe($service, $linkedLpjIds);
    $description = $service->publicDescription() ?: 'Informasi layanan sedang dilengkapi oleh LPKA.';
@endphp
<div class="service-detail" data-service-detail>
    <section class="service-detail-hero">
        <div class="public-container">
            <nav class="service-breadcrumb" aria-label="Jejak navigasi"><a href="{{ route('home') }}">Beranda</a><span aria-hidden="true">/</span><a href="{{ route('public.services') }}">Layanan</a><span aria-hidden="true">/</span><span aria-current="page">{{ $service->name }}</span></nav>
            <div class="service-detail-hero-grid">
                <div class="service-detail-hero-copy" data-service-reveal>
                    <p class="service-eyebrow">{{ $service->division?->name ?? 'LPKA / tingkat lembaga' }}</p>
                    <h1>{{ $service->name }}</h1>
                    <p class="service-detail-intro">{{ \Illuminate\Support\Str::limit($description, 180) }}</p>
                    <span class="service-audience"><x-sidebar-icon name="users"/>{{ $presentation['audience'] }}</span>
                    <x-public-service-actions :service="$service" :presentation="$presentation" />
                    @if($presentation['linked_lpj'])<p class="service-detail-notice">LPJ diajukan melalui proposal asal setelah kegiatan selesai dan tanggalnya diverifikasi Admin.</p>@endif
                </div>
                <div data-service-reveal><x-service-media :service="$service" :hero="true" /></div>
            </div>
        </div>
    </section>
    <div class="public-container service-detail-content">
        <nav class="service-detail-jump" aria-label="Informasi layanan"><a href="#service-about">Tentang layanan</a>@if($service->acceptsInternalSubmissions())<a href="#service-requirements">Persyaratan dokumen</a>@endif<a href="#service-how">Cara mengajukan</a></nav>
        <section id="service-about" class="service-detail-about" data-service-reveal aria-labelledby="service-about-title">
            <div><p class="service-eyebrow">KENALI LAYANANNYA</p><h2 id="service-about-title">Tentang layanan</h2></div>
            <div>
                @if(\Illuminate\Support\Str::length($description) > 180)<p class="service-detail-description">{{ $description }}</p>@endif
                <h3>Siapa yang boleh mengajukan?</h3><p>{{ $presentation['audience'] }}.</p>
                @if($presentation['linked_lpj'])<p>Gunakan proposal yang sudah disetujui. Pengajuan LPJ dilakukan dari halaman proposal setelah tanggal selesai kegiatan diverifikasi, dengan tenggat mengikuti kebijakan proposal. Unggahan terlambat tetap diterima dan ditandai.</p>@endif
                @if($service->is_confidential)<p class="service-privacy-note"><x-sidebar-icon name="files"/>Informasi pemohon dan dokumen hanya dapat dibaca oleh pihak yang berwenang.</p>@endif
                @if($presentation['external'])<p>Pengajuan menggunakan formulir eksternal. Respons formulir tersebut tidak memperoleh kode pelacakan atau persetujuan melalui sistem LPKA.</p>@endif
            </div>
        </section>
        @if($service->acceptsInternalSubmissions())
            <section id="service-requirements" class="service-detail-requirements" data-service-reveal aria-labelledby="requirements-heading">
                <div class="service-detail-section-heading"><div><p class="service-eyebrow">SEBELUM MENGAJUKAN</p><h2 id="requirements-heading">Siapkan dokumen Anda.</h2></div><span>{{ $service->requirements->where('is_required', true)->count() }} dokumen wajib</span></div>
                <div class="service-requirement-list">
                    @forelse($service->requirements as $requirement)
                        <article class="public-requirement">
                            <span class="service-requirement-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="service-requirement-copy"><h3>{{ $requirement->name }}</h3>@if($requirement->description)<p>{{ $requirement->description }}</p>@endif</div>
                            <dl><div><dt>Ketentuan</dt><dd class="{{ $requirement->is_required ? 'is-required' : '' }}">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</dd></div><div><dt>Jenis berkas</dt><dd>{{ strtoupper(implode(', ', $requirement->allowed_extensions)) }}</dd></div><div><dt>Batas ukuran</dt><dd>{{ $requirement->max_size_mb }} MB</dd></div></dl>
                        </article>
                    @empty
                        <div class="service-detail-empty"><x-service-visual-art /><p>Layanan ini tidak meminta dokumen pada formulir pengajuan.</p></div>
                    @endforelse
                </div>
            </section>
        @endif
        <section id="service-how" class="service-detail-how" data-service-reveal aria-labelledby="service-how-title">
            <div><p class="service-eyebrow">LANGKAH BERIKUTNYA</p><h2 id="service-how-title">Cara mengajukan</h2><a class="public-text-link" href="{{ route('public.guide') }}">Baca panduan lengkap &rarr;</a></div>
            <ol>
                @if($service->usesAchievementRegister())
                    <li><strong>Masuk dengan akun mahasiswa</strong><p>Pilih Catat Prestasi dan lengkapi empat tahap pengisian.</p></li><li><strong>Tambahkan sertifikat dan peserta</strong><p>Sertifikat dapat berupa file atau tautan. Data langsung tercatat sebagai Belum Diverifikasi.</p></li><li><strong>Pantau verifikasi PMB</strong><p>Lengkapi catatan perbaikan. Data terkunci setelah diverifikasi.</p></li>
                @elseif($presentation['linked_lpj'])
                    <li><strong>Buka proposal asal</strong><p>Pilih proposal yang telah memperoleh persetujuan akhir.</p></li><li><strong>Konfirmasi kegiatan selesai</strong><p>Isi tanggal selesai aktual dan tunggu verifikasi Admin.</p></li><li><strong>Unggah LPJ dari proposal</strong><p>Ikuti tenggat yang ditampilkan pada proposal, hingga pukul 23.59 WIB pada hari terakhir.</p></li>
                @elseif($presentation['external'])
                    <li><strong>Buka formulir resmi</strong><p>Gunakan tombol di halaman ini.</p></li><li><strong>Lengkapi informasi</strong><p>Ikuti pertanyaan dan persyaratan pada formulir tujuan.</p></li><li><strong>Ikuti petunjuk penyelenggara</strong><p>Informasi tindak lanjut mengikuti ketentuan formulir tersebut.</p></li>
                @elseif($service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE)
                    <li><strong>Buka Kirim Surat</strong><p>Gunakan formulir persuratan resmi LPKA.</p></li><li><strong>Isi identitas dan unggah PDF</strong><p>Pastikan isi surat dan kontak pengirim benar.</p></li><li><strong>Simpan tanda terima</strong><p>Gunakan kode dan kunci tanda terima untuk memantau surat.</p></li>
                @else
                    <li><strong>Siapkan identitas dan dokumen</strong><p>Periksa persyaratan di atas sebelum mengajukan.</p></li><li><strong>Isi pengajuan Anda</strong><p>Gunakan akun mahasiswa{{ $service->allow_guest ? ' atau jalur tamu yang tersedia' : '' }}, lalu lengkapi formulir layanan.</p></li><li><strong>Pantau dan tindak lanjuti</strong><p>Periksa status pengajuan dan lengkapi perbaikan jika diminta.</p></li>
                @endif
            </ol>
        </section>
        <section class="service-detail-bottom" data-service-reveal><div><h2>{{ $presentation['linked_lpj'] ? 'Lanjutkan dari proposal Anda.' : 'Sudah siap mengajukan?' }}</h2><p>Periksa kembali informasi dan dokumen sebelum melanjutkan.</p></div><x-public-service-actions :service="$service" :presentation="$presentation" /></section>
    </div>
</div>
@endsection

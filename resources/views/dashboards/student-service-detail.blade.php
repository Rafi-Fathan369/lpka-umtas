<x-layouts::app :title="$service->name">
    <div class="dashboard-page student-achievements student-service-detail mx-auto max-w-7xl" data-dashboard-role="mahasiswa">
        <nav class="student-service-breadcrumb" aria-label="Navigasi layanan"><a href="{{ route('student-services.index') }}" wire:navigate>Layanan LPKA</a><span aria-hidden="true">/</span><span aria-current="page">{{ $service->name }}</span></nav>
        <header class="student-service-detail-heading">
            <div class="student-service-detail-media"><x-service-media :service="$service" :hero="true" /></div>
            <div class="student-service-detail-title"><p class="student-ach-kicker">{{ $service->division?->name ?? 'LPKA UMTAS' }}</p><x-dashboard-heading>{{ $service->name }}</x-dashboard-heading>
                @if($externalUrl)<a class="student-ach-button is-primary" href="{{ $externalUrl }}" target="_blank" rel="noopener noreferrer">Buka Formulir <x-sidebar-icon name="external" /><span class="sr-only"> (buka di tab baru)</span></a>
                @elseif($service->acceptsInternalSubmissions() && $intake['href'])<a class="student-ach-button is-primary" href="{{ $intake['href'] }}" wire:navigate>Ajukan Sekarang <x-sidebar-icon name="chevron" /></a>
                @else<p class="student-service-unavailable" role="status">{{ $service->acceptsInternalSubmissions() ? 'Layanan internal sedang dikonfigurasi.' : 'Formulir belum tersedia.' }}</p>@endif
            </div>
        </header>
        <section class="student-service-detail-section" aria-labelledby="student-service-about"><h2 id="student-service-about">Tentang Layanan</h2><p class="student-service-description-full">{{ $service->publicDescription() ?: 'Informasi layanan sedang dilengkapi oleh LPKA.' }}</p></section>
        <section class="student-service-detail-section" aria-labelledby="student-service-requirements"><h2 id="student-service-requirements">Persyaratan</h2>
            <ol class="student-service-requirement-list">@forelse($service->requirements as $requirement)<li><div><h3>{{ $requirement->name }}</h3>@if($requirement->description)<p>{{ $requirement->description }}</p>@endif</div><dl><div><dt>Ketentuan</dt><dd>{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</dd></div><div><dt>Jenis berkas</dt><dd>{{ strtoupper(implode(', ', $requirement->allowed_extensions)) }}</dd></div><div><dt>Batas ukuran</dt><dd>{{ $requirement->max_size_mb }} MB</dd></div></dl></li>@empty<li class="student-service-requirement-empty">Persyaratan layanan belum dicantumkan.</li>@endforelse</ol>
        </section>
        @if($externalUrl)
            <section class="student-service-detail-section" aria-labelledby="student-service-procedure"><h2 id="student-service-procedure">Cara Mengajukan</h2><ol class="student-service-procedure"><li>Buka formulir resmi melalui tombol Buka Formulir.</li><li>Lengkapi informasi dan dokumen sesuai petunjuk pada formulir tujuan.</li><li>Ikuti ketentuan tindak lanjut dari pengelola layanan.</li></ol></section>
        @endif
        <footer><a class="student-ach-button" href="{{ route('student-services.index') }}" wire:navigate>Kembali ke Layanan</a></footer>
    </div>
</x-layouts::app>

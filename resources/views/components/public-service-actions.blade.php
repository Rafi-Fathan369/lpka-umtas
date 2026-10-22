@props(['service', 'presentation'])
<div class="service-detail-actions">
    @if($presentation['href'])
        <a class="public-button public-button-primary" href="{{ $presentation['href'] }}" @if($presentation['external'])target="_blank" rel="noopener noreferrer"@endif>{{ $presentation['label'] }} <span aria-hidden="true">&rarr;</span>@if($presentation['external'])<span class="sr-only"> (buka di tab baru)</span>@endif</a>
    @endif
    @if($presentation['guest_href'])
        <a class="public-button" href="{{ $presentation['guest_href'] }}">Ajukan sebagai tamu</a>
    @endif
    @if(!$presentation['ready'])
        <p>{{ $service->acceptsInternalSubmissions() ? 'Layanan belum siap menerima pengajuan. Hubungi pengelola layanan.' : 'Formulir eksternal belum tersedia. Hubungi pengelola layanan.' }}</p>
    @elseif(!$presentation['href'])
        <p>Pengajuan layanan ini menggunakan akun mahasiswa.</p>
    @endif
</div>

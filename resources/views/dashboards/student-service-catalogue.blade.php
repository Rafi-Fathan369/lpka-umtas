<x-layouts::app title="Layanan LPKA">
    <div class="dashboard-page student-achievements student-service-catalogue mx-auto max-w-7xl" data-dashboard-role="mahasiswa">
        <header class="student-catalogue-heading"><p class="student-ach-kicker">RUANG MAHASISWA</p><x-dashboard-heading>Layanan LPKA</x-dashboard-heading><p>Pilih layanan kemahasiswaan dan akses formulir yang tersedia.</p></header>
        <nav class="student-service-tabs" aria-label="Navigasi Layanan LPKA"><a href="{{ route('student-services.index') }}" @if($tab === 'catalogue') aria-current="page" @endif wire:navigate>Daftar Layanan</a><a href="{{ route('student-services.index', ['tab' => 'applications']) }}" @if($tab === 'applications') aria-current="page" @endif wire:navigate>Pengajuan Saya</a></nav>
        @if($tab === 'applications')
            @include('dashboards.student-service-applications')
        @else
        <form class="student-catalogue-search" method="GET" action="{{ route('student-services.index') }}">
            <div><label for="student-service-search">Cari layanan</label><input id="student-service-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Nama atau kode layanan"></div>
            <button type="submit" class="student-ach-button is-primary">Cari</button>
            @if($search !== '')<a class="student-ach-text-link" href="{{ route('student-services.index') }}" wire:navigate>Reset</a>@endif
        </form>
        @if($errors->any())<ul class="student-catalogue-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <p class="student-catalogue-count" role="status">{{ $services->total() }} layanan {{ $search !== '' ? 'ditemukan' : 'tersedia' }}</p>
        <div class="student-service-grid">
            @forelse($services as $service)<x-student-service-card :service="$service" :full="true" />
            @empty<div class="student-services-empty"><p>{{ $search !== '' ? 'Layanan tidak ditemukan. Coba kata kunci lain.' : 'Belum ada layanan lain yang dipublikasikan.' }}</p>@if($search !== '')<a class="student-ach-text-link" href="{{ route('student-services.index') }}" wire:navigate>Lihat semua layanan</a>@endif</div>@endforelse
        </div>
        {{ $services->links() }}
        @endif
    </div>
</x-layouts::app>

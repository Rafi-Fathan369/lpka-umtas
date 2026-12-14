<section class="student-services" aria-labelledby="student-services-heading">
    <header class="student-ach-section-heading"><div><h2 id="student-services-heading">AKSES LAYANAN LPKA</h2><p>Temukan informasi dan formulir layanan kemahasiswaan yang Anda butuhkan.</p></div><a class="student-ach-text-link" href="{{ route('student-services.index') }}" wire:navigate>Lihat Semua Layanan <x-sidebar-icon name="chevron" /></a></header>
    <div class="student-service-grid">
        @forelse($services as $service)
            <x-student-service-card :service="$service" />
        @empty
            <p class="student-services-empty">Belum ada layanan lain yang dipublikasikan. Informasi terbaru tersedia di halaman Layanan LPKA.</p>
        @endforelse
    </div>
</section>

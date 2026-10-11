<section aria-labelledby="workspace-shortcuts" class="space-y-3">
    <h2 id="workspace-shortcuts">{{ $role === 'mahasiswa' ? 'Layanan dan tindak lanjut' : 'Ruang kerja operasional' }}</h2>
    <div class="dashboard-shortcuts">
        @if($role === 'mahasiswa')
            <x-dashboard-shortcut :href="route('public.services')" icon="document-text" description="Lihat persyaratan dan pilihan layanan yang tersedia.">Layanan tersedia</x-dashboard-shortcut>
            <x-dashboard-shortcut :href="route('dashboard', ['status' => 'REVISION_REQUIRED'])" icon="pencil-square" description="Tampilkan pengajuan Anda yang memerlukan perbaikan.">Perlu revisi</x-dashboard-shortcut>
            @can('viewAny', \App\Models\Submission::class)<x-dashboard-shortcut :href="route('submissions.index')" icon="folder" description="Buka detail, riwayat, dan dokumen resmi pada pengajuan Anda.">Riwayat pengajuan</x-dashboard-shortcut>@endcan
        @else
            @can('viewAny', \App\Models\LetterDetail::class)<x-dashboard-shortcut :href="route('correspondence.index')" icon="envelope" description="Klasifikasi, disposisi, dan tindak lanjut surat sesuai kewenangan.">Surat masuk</x-dashboard-shortcut>@endcan
            @can('viewAny', \App\Models\InternalTask::class)<x-dashboard-shortcut :href="route('internal-tasks.index')" icon="clipboard-document-list" :description="$role === 'kepala_lpka' ? 'Tinjau tugas yang Anda berikan dan versi dokumen untuk disetujui.' : 'Buka tugas yang ditujukan kepada Anda; catat penyerahan fisik secara terpisah.'">{{ $role === 'kepala_lpka' ? 'Penugasan yang diberikan' : 'Kotak masuk penugasan' }}</x-dashboard-shortcut>@endcan
            @can('viewAny', \App\Models\Agenda::class)<x-dashboard-shortcut :href="route('agendas.index')" icon="calendar-days" :description="$role === 'kepala_bagian' ? 'Agenda bagian dalam lingkup akses Anda.' : ($role === 'kepala_lpka' ? 'Agenda lembaga dan kalender yang dapat Anda akses.' : 'Kelola jadwal dan peninjauan publikasi agenda.')">Agenda & Kalender</x-dashboard-shortcut>@endcan
            @can('viewAny', \App\Models\ReportArchive::class)<x-dashboard-shortcut :href="route('report-archives.index')" icon="folder" description="Buka laporan internal dan riwayat versi yang diizinkan.">Laporan & Arsip</x-dashboard-shortcut>@elsecan('viewSystemReports')<x-dashboard-shortcut :href="route('reports.index')" icon="document-chart-bar" description="Lihat agregat operasional sesuai lingkup akses.">Laporan Sistem</x-dashboard-shortcut>@endcan
            @if(auth()->user()->hasRole('super_admin') && auth()->user()->can('manage-services'))<x-dashboard-shortcut :href="route('services.index')" icon="clipboard-document-list" description="Kelola layanan, persyaratan, dan konfigurasi yang tersedia.">Master Layanan</x-dashboard-shortcut>@endif
            @can('managePublicContent', [\App\Models\User::class, 'news'])<x-dashboard-shortcut :href="route('public-content.index', 'news')" icon="newspaper" description="Kelola berita dan konten resmi melalui CMS.">Berita & Konten</x-dashboard-shortcut>@endcan
        @endif
    </div>
</section>

<div class="premium-admin" data-premium-entrance>
    <header class="premium-hero">
        <div><p class="premium-kicker">LPKA UMTAS / RUANG KERJA OPERASIONAL</p><x-dashboard-heading>Fokus pada langkah berikutnya.</x-dashboard-heading><p>Tinjau pengajuan, arahkan layanan, tuntaskan administrasi.</p>
        @can('reviewAny', \App\Models\Submission::class)<a class="premium-hero-action" href="{{ route('workflow.queue') }}"><strong>{{ $metrics['queue'] }}</strong><span>Menunggu pemeriksaan Anda<small>Buka antrean tindakan</small></span><x-sidebar-icon name="chevron"/></a>@endcan</div>
        <x-management-illustration />
    </header>
    <dl class="premium-metric-strip" aria-label="Ringkasan pengajuan">
        @foreach(['total' => 'Total pengajuan', 'submitted' => 'Pengajuan baru', 'in_review' => 'Dalam peninjauan', 'revision_required' => 'Perlu revisi', 'completed' => 'Selesai', 'rejected' => 'Ditolak'] as $key => $label)<div><dt>{{ $label }}</dt><dd>{{ number_format($metrics[$key], 0, ',', '.') }}</dd></div>@endforeach
    </dl>
    @include('service-master.feedback')
    @can('create', \App\Models\Achievement::class)<div class="ach-actions"><a class="ach-button ach-primary" href="{{ route('achievements.create') }}"><flux:icon.plus class="size-4"/>Tambah Prestasi</a><a class="ach-button" href="{{ route('achievements.index', ['tab' => 'analytics']) }}">Statistik Prestasi</a></div>@endcan
    @include('submissions.admin-coordination-panel')
    <div class="premium-overview-grid">
        <section class="premium-workspace" data-premium-tabs>
            <header><div><p class="premium-kicker">PERLU TINDAKAN</p><h2>Pengajuan dan pemeriksaan</h2></div><a class="av3-link" href="{{ route('workflow.queue', ['scope' => 'all']) }}">Semua pengajuan <x-sidebar-icon name="chevron"/></a></header>
            <nav class="premium-tabs" aria-label="Daftar pengajuan dashboard"><a href="#admin-queue" data-premium-tab="queue">Antrean Anda</a><a href="#admin-recent" data-premium-tab="recent">Pengajuan terbaru</a></nav>
            <div id="admin-queue" data-premium-panel="queue"><x-submission-records :submissions="$queue" label="Antrean tindakan Anda" :show-stage="true" empty-message="Tidak ada pengajuan yang menunggu tindakan Anda."/>{{ $queue->links() }}</div>
            <div id="admin-recent" data-premium-panel="recent"><h2 class="sr-only">Pengajuan terbaru</h2>
                <form class="premium-inline-filter" method="GET" action="{{ route('dashboard') }}#admin-recent"><label for="dashboard-status" class="sr-only">Status</label><select id="dashboard-status" name="status"><option value="">Semua status</option>@foreach($statusLabels as $status => $label)@if($status !== 'DRAFT')<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>@endif@endforeach</select><label for="dashboard-service" class="sr-only">Layanan</label><select id="dashboard-service" name="service_type_id"><option value="">Semua layanan</option>@foreach($filterServices as $service)<option value="{{ $service->id }}" @selected((string)($filters['service_type_id'] ?? '') === (string)$service->id)>{{ $service->name }}</option>@endforeach</select><button class="av3-button" type="submit">Filter</button></form>
                <x-submission-records :submissions="$recentSubmissions" label="Pengajuan terbaru" :show-division="true" empty-message="Belum ada pengajuan yang sesuai."/>{{ $recentSubmissions->fragment('admin-recent')->links() }}
            </div>
        </section>
        <aside class="premium-context-panel"><p class="premium-kicker">OPERASIONAL</p><h2>Layanan yang siap bergerak.</h2>
            <dl>@if($adminOverview['total_services'] !== null)<div><dt>Total layanan</dt><dd>{{ $adminOverview['total_services'] }}</dd></div><div><dt>Layanan aktif</dt><dd>{{ $adminOverview['active_services'] }}</dd></div>@endif @if($adminOverview['users'] !== null)<div><dt>Pengguna terdaftar</dt><dd>{{ $adminOverview['users'] }}</dd></div>@endif</dl>
            @can('viewAny', \App\Models\ServiceType::class)<a href="{{ route('services.index') }}">Kelola layanan <x-sidebar-icon name="chevron"/></a>@endcan
            @if($proposalSummary !== null)<a class="premium-proposal-link" href="{{ route('submissions.proposals') }}"><span>Proposal & LPJ kegiatan<small>{{ $proposalSummary['pending'] }} tanggal perlu verifikasi · {{ $proposalSummary['late'] }} terlambat</small></span><x-sidebar-icon name="chevron"/></a>@endif
        </aside>
    </div>
    <section class="premium-activity"><header><p class="premium-kicker">JEJAK PEKERJAAN</p><h2>Aktivitas workflow terbaru</h2></header><ol>@forelse($activity as $event)<li><span class="premium-activity-dot" aria-hidden="true"></span><div><a href="{{ route('submissions.show', $event->submission_id) }}">{{ $event->submission->title }}</a><p>{{ ['SUBMITTED' => 'Pengajuan dikirim', 'ADMIN_VERIFIED' => 'Verifikasi administrasi selesai', 'REVISION_REQUESTED' => 'Revisi diminta', 'REVISION_UPLOADED' => 'Dokumen revisi dikirim', 'REVISED' => 'Revisi lengkap', 'APPROVED' => 'Tahap disetujui', 'REJECTED' => 'Pengajuan ditolak', 'COMPLETED' => 'Pengajuan selesai'][$event->action] }}</p></div><time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->setTimezone('Asia/Jakarta')->format('d M H:i') }} WIB</time></li>@empty<li><p>Belum ada aktivitas workflow yang dapat ditampilkan.</p></li>@endforelse</ol>{{ $activity->links() }}</section>
</div>

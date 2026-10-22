@php
    $titles = ['mahasiswa' => 'Dashboard Mahasiswa', 'super_admin' => 'Dashboard Super Admin', 'kepala_bagian' => 'Dashboard Kepala Bagian', 'kepala_lpka' => 'Dashboard Kepala LPKA'];
    $metricLabels = match ($role) {
        'mahasiswa' => ['total' => 'Total pengajuan', 'in_process' => 'Sedang diproses', 'revision_required' => 'Perlu revisi', 'completed' => 'Selesai'],
        'super_admin' => ['total' => 'Total pengajuan', 'submitted' => 'Pengajuan baru', 'in_review' => 'Dalam peninjauan', 'revision_required' => 'Perlu revisi', 'completed' => 'Selesai', 'rejected' => 'Ditolak', 'queue' => 'Antrian verifikasi'],
        'kepala_bagian' => ['total' => 'Total pengajuan bagian', 'queue' => 'Menunggu review', 'in_review' => 'Dalam peninjauan', 'revision_required' => 'Perlu revisi', 'completed' => 'Selesai', 'rejected' => 'Ditolak'],
        'kepala_lpka' => ['total' => 'Total pengajuan lembaga', 'queue' => 'Menunggu persetujuan', 'in_review' => 'Dalam peninjauan', 'revision_required' => 'Perlu revisi', 'completed' => 'Selesai', 'rejected' => 'Ditolak'],
    };
    $statusLabels = ['DRAFT' => 'Draf', 'SUBMITTED' => 'Menunggu pemeriksaan', 'IN_REVIEW' => 'Dalam peninjauan', 'REVISION_REQUIRED' => 'Perlu revisi', 'REVISED' => 'Revisi dikirim', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'COMPLETED' => 'Selesai'];
@endphp
<x-layouts::app :title="$titles[$role]">
    <div class="dashboard-page {{ $role === 'super_admin' ? 'v4-overview' : '' }} mx-auto max-w-7xl space-y-8" data-dashboard-role="{{ $role }}">
        @if($role === 'super_admin')
            @include('dashboards.premium')
        @else
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <x-dashboard-heading class="text-2xl font-semibold tracking-tight">{{ $titles[$role] }}</x-dashboard-heading>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                    @if ($role === 'mahasiswa') Ringkasan pengajuan layanan Anda.
                    @elseif ($role === 'kepala_bagian') {{ $division?->name }}. Ringkasan pengajuan yang telah dikirim ke bagian Anda.
                    @else Ringkasan pengajuan yang telah dikirim di seluruh bagian. Data rahasia ditampilkan sebagai jumlah tanpa identitas pemohon.
                    @endif
                </p>
                <p class="dashboard-context-label">{{ $role === 'kepala_bagian' ? $division?->name : ($role === 'mahasiswa' ? 'Pengajuan dan dokumen milik Anda' : ($role === 'kepala_lpka' ? 'Keputusan sesuai alur layanan yang dikonfigurasi' : 'Verifikasi dan administrasi layanan')) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('viewAny', \App\Models\Achievement::class)<flux:button :href="route('achievements.index', $role === 'kepala_lpka' ? ['tab' => 'analytics'] : [])" size="sm" wire:navigate>{{ $role === 'mahasiswa' ? 'Prestasi Saya' : 'Prestasi Mahasiswa' }}</flux:button>@endcan
                @if ($role === 'mahasiswa')
                    @can('create', \App\Models\Submission::class)<flux:button :href="route('submissions.create')" variant="primary" size="sm" wire:navigate>Buat Pengajuan</flux:button>@endcan
                    @can('viewAny', \App\Models\Submission::class)<flux:button :href="route('submissions.index')" size="sm" wire:navigate>Pengajuan Saya</flux:button>@endcan
                @else
                    @can('reviewAny', \App\Models\Submission::class)<flux:button :href="route('workflow.queue')" variant="primary" size="sm" wire:navigate>Buka workflow</flux:button>@endcan
                @endif
            </div>
        </header>
        @if($proposalSummary !== null)<a class="plj-dashboard-link" href="{{ route('submissions.proposals') }}"><span><strong>Proposal & LPJ kegiatan</strong><p>{{ $proposalSummary['total'] }} proposal terhubung · {{ $proposalSummary['pending'] }} tanggal menunggu verifikasi · {{ $proposalSummary['late'] }} terlambat.</p></span><span class="plj-button plj-button-soft">Buka monitoring<flux:icon.arrow-right class="size-4"/></span></a>@endif

        <dl class="{{ $role === 'super_admin' ? 'av3-metrics' : 'dashboard-metrics' }}" aria-label="Ringkasan pengajuan">
            @foreach ($metricLabels as $key => $label)
                @if($role === 'super_admin')
                    <x-admin-metric :label="$key === 'queue' ? 'Menunggu pemeriksaan Anda' : $label" :value="$metrics[$key]" :tone="match($key) { 'queue', 'submitted' => 'amber', 'revision_required' => 'violet', 'completed' => 'teal', 'rejected' => 'red', default => 'blue' }" :icon="match($key) { 'completed' => 'check-circle', 'queue' => 'inbox-stack', 'revision_required' => 'pencil-square', default => 'document-text' }" />
                @else
                <div><dt class="text-sm text-zinc-600 dark:text-zinc-300">{{ $label }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($metrics[$key], 0, ',', '.') }}</dd></div>
                @endif
            @endforeach
            @if($role === 'super_admin')
                @if($adminOverview['total_services'] !== null)<x-admin-metric label="Total layanan" :value="$adminOverview['total_services']" icon="squares-2x2" />@endif
                @if($adminOverview['active_services'] !== null)<x-admin-metric label="Layanan aktif" :value="$adminOverview['active_services']" icon="squares-2x2" tone="teal" />@endif
                @if($adminOverview['users'] !== null)<x-admin-metric label="Pengguna terdaftar" :value="$adminOverview['users']" icon="users" tone="violet" />@endif
            @endif
        </dl>
        @if($role === 'super_admin')@include('dashboards.admin-priorities')@include('dashboards.status-visual')@endif

        @if ($queue !== null)
            <section class="space-y-3" aria-labelledby="queue-heading">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="queue-heading" class="text-lg font-semibold">{{ $role === 'kepala_lpka' ? 'Menunggu persetujuan Anda' : 'Antrian pemeriksaan Anda' }}</h2><a href="{{ route('workflow.queue') }}" class="text-sm underline underline-offset-4">Lihat workflow</a></div>
                <x-submission-records :submissions="$queue" label="Antrean tindakan Anda" :show-stage="true" empty-message="Tidak ada pengajuan yang menunggu tindakan Anda." />
                {{ $queue->links() }}
            </section>
        @endif

        @include('dashboards.shortcuts')

        <section class="space-y-4" aria-labelledby="submissions-heading">
            <h2 id="submissions-heading" class="text-lg font-semibold">Pengajuan terbaru</h2>
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-44"><label for="dashboard-status" class="mb-1 block text-sm">Status</label><select id="dashboard-status" name="status" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800"><option value="">Semua status</option>@foreach ($statusLabels as $status => $label)@if ($role === 'mahasiswa' || $status !== 'DRAFT')<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>@endif@endforeach</select></div>
                <div class="min-w-44"><label for="dashboard-service" class="mb-1 block text-sm">Layanan</label><select id="dashboard-service" name="service_type_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800"><option value="">Semua layanan</option>@foreach ($filterServices as $service)<option value="{{ $service->id }}" @selected((string) ($filters['service_type_id'] ?? '') === (string) $service->id)>{{ $service->name }}</option>@endforeach</select></div>
                <flux:button type="submit" size="sm">Terapkan filter</flux:button><a href="{{ route('dashboard') }}" class="py-2 text-sm underline underline-offset-4">Reset</a>
            </form>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">Filter berlaku untuk daftar pengajuan terbaru. Ringkasan jumlah tetap mencakup seluruh pengajuan dalam lingkup akses Anda.</p>
            @if ($errors->any())<ul class="text-sm text-red-700 dark:text-red-400" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            <x-submission-records :submissions="$recentSubmissions" label="Pengajuan terbaru" :show-division="in_array($role, ['super_admin', 'kepala_lpka'], true)" empty-message="Belum ada pengajuan yang sesuai." />
            {{ $recentSubmissions->links() }}
        </section>

        @if ($serviceCounts !== null)
            <div class="grid gap-8 lg:grid-cols-2">
                @if ($divisionCounts !== null)<section class="space-y-3" aria-labelledby="division-heading"><h2 id="division-heading" class="text-lg font-semibold">Pengajuan per bagian</h2>@include('dashboards.breakdown', ['rows' => $divisionCounts, 'column' => 'Bagian'])</section>@endif
                <section class="space-y-3" aria-labelledby="service-heading"><h2 id="service-heading" class="text-lg font-semibold">Pengajuan per layanan</h2>@include('dashboards.breakdown', ['rows' => $serviceCounts, 'column' => 'Layanan'])</section>
            </div>
        @endif

        @if ($monthlyTrend !== [])
            @php($trendMax = max(1, max(array_column($monthlyTrend, 'total'))))
            <section class="max-w-3xl space-y-3" aria-labelledby="trend-heading"><h2 id="trend-heading" class="text-lg font-semibold">Tren pengajuan enam bulan terakhir</h2><p class="text-sm text-zinc-600 dark:text-zinc-300">Jumlah berdasarkan tanggal kirim, termasuk layanan rahasia tanpa identitas pemohon.</p><x-dashboard-table mobile="compact" label="Tren pengajuan bulanan"><table class="w-full text-left text-sm"><thead><tr class="border-b border-zinc-300 dark:border-zinc-600"><th scope="col" class="py-2">Bulan</th><th scope="col" class="px-3 text-right">Jumlah</th><th scope="col" class="px-3"><span class="sr-only">Perbandingan jumlah bulanan</span></th></tr></thead><tbody>@foreach ($monthlyTrend as $month)<tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3">{{ $month['label'] }}</td><td class="px-3 text-right tabular-nums">{{ $month['total'] }}</td><td class="w-1/2 px-3"><div class="h-2 bg-zinc-100 dark:bg-zinc-700" aria-hidden="true"><div class="h-2 bg-zinc-600 dark:bg-zinc-300" style="width: {{ round($month['total'] / $trendMax * 100) }}%"></div></div></td></tr>@endforeach</tbody></table></x-dashboard-table></section>
        @endif

        @if ($activity !== null)
            <section class="space-y-3" aria-labelledby="activity-heading"><h2 id="activity-heading" class="text-lg font-semibold">Aktivitas workflow terbaru</h2><ol class="divide-y divide-zinc-200 dark:divide-zinc-700">@forelse ($activity as $event)<li class="flex flex-wrap justify-between gap-3 py-3"><div><a class="text-sm font-medium underline underline-offset-4" href="{{ route('submissions.show', $event->submission_id) }}">{{ $event->submission->title }}</a><p class="mt-1 text-sm">{{ ['SUBMITTED' => 'Pengajuan dikirim', 'ADMIN_VERIFIED' => 'Verifikasi administrasi selesai', 'REVISION_REQUESTED' => 'Revisi diminta', 'REVISION_UPLOADED' => 'Dokumen revisi dikirim', 'REVISED' => 'Revisi lengkap', 'APPROVED' => 'Tahap disetujui', 'REJECTED' => 'Pengajuan ditolak', 'COMPLETED' => 'Pengajuan selesai'][$event->action] }}</p></div><time class="text-xs text-zinc-500 dark:text-zinc-400" datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('d/m/Y H:i') }}</time></li>@empty<li class="py-5 text-sm text-zinc-600 dark:text-zinc-300">Belum ada aktivitas workflow yang dapat ditampilkan.</li>@endforelse</ol>{{ $activity->links() }}</section>
        @endif

        @if ($notifications !== null)
            <section class="space-y-3" aria-labelledby="notifications-heading"><div class="flex items-center justify-between gap-3"><h2 id="notifications-heading" class="text-lg font-semibold">Notifikasi terbaru</h2><a href="{{ route('notifications.index') }}" class="text-sm underline underline-offset-4">Semua notifikasi</a></div><ol class="divide-y divide-zinc-200 dark:divide-zinc-700">@forelse ($notifications as $notification)<li class="flex flex-wrap items-start justify-between gap-3 py-3"><div><p class="text-sm font-medium">{{ $notification->data['message'] ?? 'Pembaruan pengajuan.' }}</p><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $notification->created_at->format('d/m/Y H:i') }} · {{ $notification->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</p></div><form method="POST" action="{{ route('notifications.open', $notification->id) }}">@csrf<flux:button type="submit" size="sm">Buka pengajuan</flux:button></form></li>@empty<li class="py-5 text-sm text-zinc-600 dark:text-zinc-300">Belum ada notifikasi.</li>@endforelse</ol>{{ $notifications->links() }}</section>
        @endif
        @endif
    </div>
</x-layouts::app>

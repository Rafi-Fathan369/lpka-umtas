<x-layouts::app :title="auth()->user()->hasRole('super_admin') ? 'Pengajuan' : 'Antrian Pemeriksaan'">
    <div class="dashboard-page av3-page mx-auto max-w-6xl space-y-6">
        <header><x-dashboard-heading>{{ auth()->user()->hasRole('super_admin') ? 'Pengajuan & LPJ' : 'Antrian pemeriksaan' }}</x-dashboard-heading><p class="mt-2 text-sm">Pengajuan yang menunggu tindakan pada tahap dan bagian yang menjadi kewenangan Anda.</p></header>
        @include('submissions.navigation')
        @include('service-master.feedback')
        @if(!auth()->user()->hasRole('super_admin'))
        <nav class="v4-status-filters" aria-label="Filter status antrean"><a href="{{ route('workflow.queue') }}" @if(empty($filters['status'])) aria-current="page" @endif>Semua antrean <strong>{{ $counts->sum() }}</strong></a>@foreach(['SUBMITTED' => 'Baru', 'IN_REVIEW' => 'Dalam peninjauan', 'REVISED' => 'Revisi dikirim'] as $statusValue => $statusLabel)<a href="{{ route('workflow.queue', array_filter(['status' => $statusValue, 'q' => $filters['q'] ?? null])) }}" @if(($filters['status'] ?? '') === $statusValue) aria-current="page" @endif>{{ $statusLabel }} <strong>{{ $counts[$statusValue] ?? 0 }}</strong></a>@endforeach</nav>
        @endif
        <form method="GET" class="av3-filters v4-filter-panel"><div><label for="workflow-search">Judul atau kode pelacakan</label><input id="workflow-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150"></div><input type="hidden" name="scope" value="{{ $filters['scope'] ?? '' }}"><input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}"><button class="av3-button" type="submit">Cari pengajuan</button><a class="av3-link" href="{{ route('workflow.queue') }}">Reset</a></form>
        <p class="av3-muted">Ringkasan status mengikuti seluruh antrean berwenang. Pencarian hanya menyaring antrean tersebut. Buka pengajuan untuk melihat dokumen dan tindakan yang tersedia.</p>
        <x-submission-records :submissions="$submissions" label="Antrean pemeriksaan" :show-applicant="true" :show-division="true" :show-stage="true" empty-message="Tidak ada pengajuan yang menunggu tindakan." />
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

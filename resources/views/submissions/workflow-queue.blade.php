<x-layouts::app :title="'Pemeriksaan layanan'">
    <div class="dashboard-page av3-page mx-auto max-w-6xl space-y-6">
        <header><x-dashboard-heading>Pemeriksaan layanan</x-dashboard-heading><p class="mt-2 text-sm">Pantau progres pengajuan atau buka antrean yang menunggu tindakan Anda.</p></header>
        @include('submissions.navigation')
        @include('service-master.feedback')
        <form method="GET" class="av3-filters v4-filter-panel"><div><label for="workflow-search">Judul atau kode pelacakan</label><input id="workflow-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150"></div><input type="hidden" name="scope" value="{{ $filters['scope'] ?? '' }}"><div><label for="workflow-status">Status</label><select id="workflow-status" name="status"><option value="">Semua status</option>@foreach(['SUBMITTED'=>'Baru','IN_REVIEW'=>'Dalam pemeriksaan','REVISED'=>'Revisi dikirim','REVISION_REQUIRED'=>'Menunggu revisi','APPROVED'=>'Disetujui','COMPLETED'=>'Selesai','REJECTED'=>'Ditolak'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div><button class="av3-button" type="submit">Cari pengajuan</button><a class="av3-link" href="{{ route('workflow.queue', ['scope' => $filters['scope'] ?? 'queue']) }}">Reset</a></form>
        <p class="av3-muted">{{ ($filters['scope'] ?? '') === 'all' ? 'Pengajuan tetap terlihat setelah diteruskan, sesuai hak akses Anda.' : 'Hanya pengajuan yang saat ini menunggu tindakan Anda.' }}</p>
        <x-submission-records :submissions="$submissions" label="Antrean pemeriksaan" :show-applicant="true" :show-division="true" :show-stage="true" empty-message="Tidak ada pengajuan yang menunggu tindakan." />
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

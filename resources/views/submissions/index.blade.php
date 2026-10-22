<x-layouts::app title="Pengajuan Saya">
    <div class="dashboard-page mx-auto max-w-5xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4"><x-dashboard-heading>Pengajuan saya</x-dashboard-heading><flux:button :href="route('submissions.create')" variant="primary">Buat pengajuan</flux:button></header>
        <x-submission-records :submissions="$submissions" label="Pengajuan milik Anda" date-field="created_at" date-label="Dibuat" empty-message="Belum ada pengajuan." />
        <a class="plj-dashboard-link" href="{{ route('submissions.proposals') }}"><span><strong>Proposal & LPJ kegiatan</strong><p>Konfirmasi kegiatan selesai, lihat tenggat, dan kirim LPJ.</p></span><flux:icon.arrow-right class="size-5"/></a>
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

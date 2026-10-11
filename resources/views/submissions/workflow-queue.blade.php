<x-layouts::app title="Antrian Pemeriksaan">
    <div class="dashboard-page mx-auto max-w-6xl space-y-6">
        <header><x-dashboard-heading>Antrian pemeriksaan</x-dashboard-heading><p class="mt-2 text-sm">Pengajuan yang menunggu tindakan pada tahap dan bagian yang menjadi kewenangan Anda.</p></header>
        @include('service-master.feedback')
        <x-submission-records :submissions="$submissions" label="Antrean pemeriksaan" :show-division="true" :show-stage="true" empty-message="Tidak ada pengajuan yang menunggu tindakan." />
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

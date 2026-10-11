<x-layouts::app title="Buat Pengajuan">
    <div class="dashboard-page mx-auto max-w-3xl space-y-6">
        <header><a href="{{ route('submissions.index') }}" class="text-sm underline">Pengajuan saya</a><x-dashboard-heading class="mt-3">Buat pengajuan</x-dashboard-heading></header>
        @include('submissions.form')
    </div>
</x-layouts::app>

<x-layouts::app title="Manajemen Layanan">
    <div class="dashboard-page mx-auto max-w-6xl space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <x-dashboard-heading>Manajemen Layanan</x-dashboard-heading>
                <flux:text class="mt-2">Kelola bagian penanggung jawab, persyaratan dokumen, dan urutan peninjauan layanan LPKA.</flux:text>
            </div>
            <flux:button :href="route('services.create')" variant="primary">Tambah layanan</flux:button>
        </header>
        @include('service-master.feedback')
        <details class="border-y border-zinc-200 py-4"><summary class="cursor-pointer font-medium">Konfigurasi awal LPJ, SK dan Kirim Surat</summary><div class="mt-5">@include('service-master.operational-setup')</div></details>
        <div class="min-w-0 border-y border-zinc-200 dark:border-zinc-700">
            <x-dashboard-table mobile="records" label="Daftar layanan"><table role="table" class="w-full text-left text-sm">
                <thead role="rowgroup" class="text-xs uppercase text-zinc-500">
                    <tr role="row"><th role="columnheader" scope="col" class="px-3 py-3">Layanan</th><th role="columnheader" scope="col" class="px-3 py-3">Bagian</th><th role="columnheader" scope="col" class="px-3 py-3">Akses tamu</th><th role="columnheader" scope="col" class="px-3 py-3">Kerahasiaan</th><th role="columnheader" scope="col" class="px-3 py-3">Status</th><th role="columnheader" scope="col" class="px-3 py-3"><span class="sr-only">Tindakan</span></th></tr>
                </thead>
                <tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($services as $service)
                        <tr role="row">
                            <td role="cell" class="px-3 py-4"><a href="{{ route('services.edit', $service) }}" class="font-medium underline-offset-4 hover:underline">{{ $service->name }}</a><p class="mt-1 text-xs text-zinc-500">{{ $service->code }}</p></td>
                            <td role="cell" class="px-3 py-4"><span class="dashboard-record-label" aria-hidden="true">Bagian</span>{{ $service->division?->code ?? 'LPKA' }}</td>
                            <td role="cell" class="px-3 py-4"><span class="dashboard-record-label" aria-hidden="true">Akses tamu</span>{{ $service->acceptsInternalSubmissions() ? ($service->allow_guest ? 'Diizinkan' : 'Login wajib') : $service->submission_method->label() }}</td>
                            <td role="cell" class="px-3 py-4"><span class="dashboard-record-label" aria-hidden="true">Kerahasiaan</span>{{ $service->is_confidential ? 'Rahasia' : 'Standar' }}</td>
                            <td role="cell" class="px-3 py-4"><span class="dashboard-record-label" aria-hidden="true">Status</span>{{ $service->archived_at ? 'Diarsipkan' : ($service->is_active ? 'Aktif' : 'Nonaktif') }}<p class="text-xs">{{ $service->is_public ? 'Katalog publik' : 'Tidak di katalog publik' }}</p>@if($service->division_id !== null && ! $service->division?->is_active)<p class="text-xs text-zinc-500">Bagian nonaktif</p>@endif<p class="mt-2 text-xs">{{ app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service) ? 'Siap menerima pengajuan' : 'Perlu konfigurasi / aktivasi' }}</p></td>
                            <td role="cell" class="px-3 py-4 text-right"><span class="dashboard-record-label" aria-hidden="true">Tindakan</span><a href="{{ route('services.edit', $service) }}" class="underline underline-offset-4">Kelola</a></td>
                        </tr>
                    @empty
                        <tr role="row"><td role="cell" colspan="6" class="px-3 py-8 text-zinc-500">Belum ada layanan. Tambahkan layanan untuk mulai mengatur persyaratan dan workflow.</td></tr>
                    @endforelse
                </tbody>
            </table></x-dashboard-table>
        </div>
        {{ $services->links() }}
    </div>
</x-layouts::app>

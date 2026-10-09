<x-layouts::app title="Manajemen Layanan">
    <div class="mx-auto max-w-6xl space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">Manajemen Layanan</flux:heading>
                <flux:text class="mt-2">Kelola bagian penanggung jawab, persyaratan dokumen, dan urutan peninjauan layanan LPKA.</flux:text>
            </div>
            <flux:button :href="route('services.create')" variant="primary">Tambah layanan</flux:button>
        </header>
        @include('service-master.feedback')
        <details class="border-y border-zinc-200 py-4"><summary class="cursor-pointer font-medium">Konfigurasi awal LPJ, SK dan Kirim Surat</summary><div class="mt-5">@include('service-master.operational-setup')</div></details>
        <div class="overflow-x-auto border-y border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-zinc-500">
                    <tr><th class="px-3 py-3">Layanan</th><th class="px-3 py-3">Bagian</th><th class="px-3 py-3">Akses tamu</th><th class="px-3 py-3">Kerahasiaan</th><th class="px-3 py-3">Status</th><th class="px-3 py-3"><span class="sr-only">Tindakan</span></th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($services as $service)
                        <tr>
                            <td class="px-3 py-4"><a href="{{ route('services.edit', $service) }}" class="font-medium underline-offset-4 hover:underline">{{ $service->name }}</a><p class="mt-1 text-xs text-zinc-500">{{ $service->code }}</p></td>
                            <td class="px-3 py-4">{{ $service->division?->code ?? 'LPKA' }}</td>
                            <td class="px-3 py-4">{{ $service->acceptsInternalSubmissions() ? ($service->allow_guest ? 'Diizinkan' : 'Login wajib') : $service->submission_method->label() }}</td>
                            <td class="px-3 py-4">{{ $service->is_confidential ? 'Rahasia' : 'Standar' }}</td>
                            <td class="px-3 py-4">{{ $service->archived_at ? 'Diarsipkan' : ($service->is_active ? 'Aktif' : 'Nonaktif') }}<p class="text-xs">{{ $service->is_public ? 'Katalog publik' : 'Tidak di katalog publik' }}</p>@if($service->division_id !== null && ! $service->division?->is_active)<p class="text-xs text-zinc-500">Bagian nonaktif</p>@endif<p class="mt-2 text-xs">{{ app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service) ? 'Siap menerima pengajuan' : 'Perlu konfigurasi / aktivasi' }}</p></td>
                            <td class="px-3 py-4 text-right"><a href="{{ route('services.edit', $service) }}" class="underline underline-offset-4">Kelola</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-zinc-500">Belum ada layanan. Tambahkan layanan untuk mulai mengatur persyaratan dan workflow.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $services->links() }}
    </div>
</x-layouts::app>

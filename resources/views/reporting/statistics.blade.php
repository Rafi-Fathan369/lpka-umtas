<x-layouts::app title="Laporan sistem">
<div class="dashboard-page mx-auto max-w-6xl space-y-7">
    @include('reporting.navigation')
    <x-dashboard-heading class="text-2xl font-semibold">Laporan sistem</x-dashboard-heading>
    @include('service-master.feedback')
    <form method="GET" class="grid gap-4 sm:grid-cols-3">
        @foreach(['date_from' => 'Tanggal mulai', 'date_to' => 'Tanggal selesai'] as $field => $label)
            <div><label for="stats-{{ $field }}" class="mb-2 block text-sm">{{ $label }}</label><input id="stats-{{ $field }}" type="date" name="{{ $field }}" required value="{{ $filters[$field] }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        @endforeach
        <div><label for="stats-division" class="mb-2 block text-sm">Bagian</label><select id="stats-division" name="division_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua dalam akses</option>
            @foreach($divisions as $division)
                <option value="{{ $division->id }}" @selected((string) ($filters['division_id'] ?? '') === (string) $division->id)>{{ $division->name }}</option>
            @endforeach
        </select></div>
        <div><label for="stats-service" class="mb-2 block text-sm">Layanan nonrahasia</label><select id="stats-service" name="service_type_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua dalam akses</option>
            @foreach($services as $service)
                <option value="{{ $service->id }}" @selected((string) ($filters['service_type_id'] ?? '') === (string) $service->id)>{{ $service->name }}</option>
            @endforeach
        </select></div>
        <div><label for="stats-status" class="mb-2 block text-sm">Status pengajuan</label><select id="stats-status" name="status" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua status</option>
            @foreach(['SUBMITTED' => 'Dikirim', 'IN_REVIEW' => 'Ditinjau', 'REVISION_REQUIRED' => 'Perlu revisi', 'REVISED' => 'Direvisi', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'COMPLETED' => 'Selesai'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select></div>
        <div class="flex items-end gap-3"><flux:button type="submit">Terapkan</flux:button><a class="self-center text-sm underline" href="{{ route('reports.index') }}">Reset</a></div>
    </form>
    <div class="flex flex-wrap items-center justify-between gap-4 border-y border-zinc-300 py-5"><p>Total pengajuan: <strong class="text-xl">{{ $total }}</strong></p><a class="text-sm underline" href="{{ route('reports.export', $filters) }}">Ekspor CSV sesuai filter</a></div>
    <p class="text-sm leading-relaxed text-zinc-500">Pengajuan dihitung berdasarkan tanggal dikirim; draf tidak dihitung. Keputusan dihitung berdasarkan tanggal keputusan. Data rahasia hanya berkontribusi pada jumlah status, bagian, bulan, dan keputusan. Rincian layanan hanya memuat pengajuan nonrahasia.</p>
    <div class="grid gap-8 md:grid-cols-2">
        <section><h2 class="mb-4 text-lg font-medium">Pengajuan per status</h2><x-dashboard-table label="Pengajuan per status"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-2">Status</th><th scope="col">Jumlah</th></tr></thead><tbody>
            @forelse($statuses as $status => $count)
                <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3"><x-submission-status :status="$status" /></td><td>{{ $count }}</td></tr>
            @empty
                <tr><td colspan="2" class="py-4">Belum ada pengajuan.</td></tr>
            @endforelse
        </tbody></table></x-dashboard-table></section>
        <section><h2 class="mb-4 text-lg font-medium">Keputusan pada periode</h2><x-dashboard-table label="Keputusan dalam periode"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-2">Keputusan</th><th scope="col">Jumlah</th></tr></thead><tbody>
            @foreach(['approved' => 'Disetujui', 'revision_requested' => 'Revisi diminta', 'rejected' => 'Ditolak'] as $decision => $label)
                <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3">{{ $label }}</td><td>{{ $decisions[$decision] ?? 0 }}</td></tr>
            @endforeach
        </tbody></table></x-dashboard-table></section>
        @foreach(['divisionCounts' => 'Pengajuan per bagian', 'serviceCounts' => 'Pengajuan per layanan nonrahasia'] as $key => $label)
            <section><h2 class="mb-4 text-lg font-medium">{{ $label }}</h2><x-dashboard-table :label="$label"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-2">Nama</th><th scope="col">Jumlah</th></tr></thead><tbody>
                @forelse($$key as $row)
                    <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3">{{ $row->name }}</td><td>{{ $row->total }}</td></tr>
                @empty
                    <tr><td colspan="2" class="py-4">Tidak ada data.</td></tr>
                @endforelse
            </tbody></table></x-dashboard-table><div class="mt-4">{{ $$key->links() }}</div></section>
        @endforeach
    </div>
    <section class="border-t border-zinc-300 pt-6"><h2 class="mb-4 text-lg font-medium">Pengajuan per bulan</h2><x-dashboard-table label="Pengajuan per bulan"><table class="w-full max-w-xl text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-2">Bulan</th><th scope="col">Jumlah</th></tr></thead><tbody>
        @forelse($months as $month)
            <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3">{{ $month->getAttribute('month') }}</td><td>{{ $month->getAttribute('total') }}</td></tr>
        @empty
            <tr><td colspan="2" class="py-4">Tidak ada data.</td></tr>
        @endforelse
    </tbody></table></x-dashboard-table></section>
    @if($questionnaireTotals !== null)
        <section class="border-t border-zinc-300 pt-6"><h2 class="text-lg font-medium">Kuesioner</h2><p class="mt-3 text-sm">Kuesioner aktif saat ini: {{ $questionnaireTotals['active'] }} · Respons pada periode: {{ $questionnaireTotals['responses'] }}</p><p class="mt-2 text-xs text-zinc-500">Rincian hasil tersedia pada pengelolaan kuesioner sesuai izin terpisah.</p></section>
    @endif
</div>
@include('ai.report-form')
</x-layouts::app>

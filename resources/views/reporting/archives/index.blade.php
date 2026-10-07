<x-layouts::app title="Arsip laporan internal">
<div class="mx-auto max-w-6xl space-y-6">
    @include('reporting.navigation')
    <div class="flex flex-wrap items-center justify-between gap-4"><h1 class="text-2xl font-semibold">Arsip laporan internal</h1>
        @can('create', \App\Models\ReportArchive::class)
            <flux:button :href="route('report-archives.create')" variant="primary">Unggah laporan</flux:button>
        @endcan
    </div>
    <p class="text-sm text-zinc-500">Dokumen internal LPKA. Versi sebelumnya dipertahankan; arsip nonaktif tetap tersedia bagi pengguna berwenang.</p>
    @include('service-master.feedback')
    <form method="GET" class="grid gap-4 sm:grid-cols-3">
        <div><label for="archive-search" class="mb-2 block text-sm">Judul / nomor dokumen</label><input id="archive-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="200" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="archive-type" class="mb-2 block text-sm">Jenis laporan</label><select id="archive-type" name="report_type_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua jenis</option>
            @foreach($types as $type)
                <option value="{{ $type->id }}" @selected((string) ($filters['report_type_id'] ?? '') === (string) $type->id)>{{ $type->name }}</option>
            @endforeach
        </select></div>
        <div><label for="archive-division" class="mb-2 block text-sm">Bagian</label><select id="archive-division" name="division_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua dalam akses</option>
            @foreach($divisions as $division)
                <option value="{{ $division->id }}" @selected((string) ($filters['division_id'] ?? '') === (string) $division->id)>{{ $division->name }}</option>
            @endforeach
        </select></div>
        <div><label for="archive-year" class="mb-2 block text-sm">Tahun</label><input id="archive-year" type="number" name="year" min="1900" max="2200" value="{{ $filters['year'] ?? '' }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="archive-period" class="mb-2 block text-sm">Periode</label><select id="archive-period" name="reporting_period_type" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua periode</option>
            @foreach(\App\Models\ReportArchive::PERIODS as $value => $label)
                <option value="{{ $value }}" @selected(($filters['reporting_period_type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select></div>
        <div><label for="archive-active" class="mb-2 block text-sm">Status arsip</label><select id="archive-active" name="is_active" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua</option><option value="1" @selected(($filters['is_active'] ?? '') === '1')>Aktif</option><option value="0" @selected(($filters['is_active'] ?? '') === '0')>Nonaktif</option></select></div>
        <div class="flex gap-4 sm:col-span-3"><flux:button type="submit">Terapkan filter</flux:button><a class="self-center text-sm underline" href="{{ route('report-archives.index') }}">Reset</a></div>
    </form>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><caption class="sr-only">Arsip sesuai hak akses</caption><thead class="border-b border-zinc-300"><tr><th class="py-3 pr-4">Laporan</th><th class="pr-4">Bagian</th><th class="pr-4">Jenis</th><th class="pr-4">Tahun / periode</th><th>Status</th></tr></thead><tbody>
        @forelse($archives as $archive)
            <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-4 pr-4"><a class="font-medium underline" href="{{ route('report-archives.show', $archive) }}">{{ $archive->title }}</a><p class="mt-1 text-xs text-zinc-500">{{ $archive->document_number }}</p></td><td class="pr-4">{{ $archive->division?->name ?? 'LPKA — seluruh lembaga' }}</td><td class="pr-4">{{ $archive->reportType->name }}</td><td class="pr-4">{{ $archive->year }} / {{ \App\Models\ReportArchive::PERIODS[$archive->reporting_period_type] }}</td><td>{{ $archive->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>
        @empty
            <tr><td colspan="5" class="py-6 text-zinc-500">Tidak ada arsip sesuai filter.</td></tr>
        @endforelse
    </tbody></table></div>
    {{ $archives->links() }}
</div>
</x-layouts::app>

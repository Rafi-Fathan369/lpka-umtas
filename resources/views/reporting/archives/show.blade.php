<x-layouts::app title="Detail arsip laporan">
<div class="dashboard-page mx-auto max-w-5xl space-y-6">
    @include('reporting.navigation')
    <div class="flex flex-wrap items-start justify-between gap-4"><x-dashboard-heading class="text-2xl font-semibold">{{ $archive->title }}</x-dashboard-heading>
        @can('update', $archive)
            <a class="text-sm underline" href="{{ route('report-archives.edit', $archive) }}">Edit metadata / status</a>
        @endcan
    </div>
    @include('service-master.feedback')
    <dl class="grid gap-5 border-y border-zinc-300 py-6 text-sm sm:grid-cols-2">
        <div><dt class="text-zinc-500">Bagian</dt><dd class="mt-1">{{ $archive->division?->name ?? 'LPKA — seluruh lembaga' }}</dd></div>
        <div><dt class="text-zinc-500">Jenis / tahun</dt><dd class="mt-1">{{ $archive->reportType->name }} / {{ $archive->year }}</dd></div>
        <div><dt class="text-zinc-500">Periode</dt><dd class="mt-1">{{ \App\Models\ReportArchive::PERIODS[$archive->reporting_period_type] }} {{ $archive->period }}<br>{{ $archive->period_start?->format('d/m/Y') }} — {{ $archive->period_end?->format('d/m/Y') }}</dd></div>
        <div><dt class="text-zinc-500">Nomor / tanggal dokumen</dt><dd class="mt-1">{{ $archive->document_number ?? '—' }} / {{ $archive->document_date?->format('d/m/Y') ?? '—' }}</dd></div>
        <div><dt class="text-zinc-500">Pengunggah pertama</dt><dd class="mt-1">{{ $archive->uploader?->name ?? 'Akun tidak tersedia' }}</dd></div>
        <div><dt class="text-zinc-500">Status</dt><dd class="mt-1">{{ $archive->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
    </dl>
    @if($archive->description)
        <p class="whitespace-pre-line text-sm leading-relaxed">{{ $archive->description }}</p>
    @endif
    <section><h2 class="text-xl font-medium">Riwayat versi berkas</h2><div class="mt-4 min-w-0"><x-dashboard-table label="Riwayat versi arsip laporan"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-3 pr-4">Versi</th><th scope="col" class="pr-4">Berkas</th><th scope="col" class="pr-4">Ukuran</th><th scope="col" class="pr-4">Pengunggah / waktu</th><th scope="col">Tindakan</th></tr></thead><tbody>
        @foreach($files as $file)
            <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-4 pr-4">v{{ $file->version }} {{ $file->is_current ? '(terkini)' : '' }}</td><td class="pr-4 break-all">{{ $file->original_name }}</td><td class="pr-4">{{ number_format($file->file_size / 1024, 1, ',', '.') }} KB</td><td class="pr-4">{{ $file->uploader?->name ?? 'Akun tidak tersedia' }}<br>{{ $file->created_at->format('d/m/Y H:i') }}</td><td><a class="underline" href="{{ route('report-archives.download', $file) }}">Unduh</a></td></tr>
        @endforeach
    </tbody></table></x-dashboard-table></div><div class="mt-5">{{ $files->links() }}</div></section>
    @can('update', $archive)
        <form method="POST" enctype="multipart/form-data" action="{{ route('report-archives.replace', $archive) }}" class="space-y-4 border-t border-zinc-300 pt-6">
            @csrf
            <label for="replacement-file" class="block text-sm font-medium">Unggah versi baru</label><input id="replacement-file" type="file" name="file" required accept=".pdf,.docx,.xlsx" class="block w-full text-sm"><p class="text-xs text-zinc-500">PDF, DOCX, XLSX tanpa makro, maksimal 20 MB. Semua versi tetap bersifat internal.</p><flux:button type="submit">Simpan versi baru</flux:button>
        </form>
    @endcan
</div>
</x-layouts::app>

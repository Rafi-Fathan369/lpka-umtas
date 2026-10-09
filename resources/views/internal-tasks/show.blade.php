<x-layouts::app :title="$task->title">
<div class="mx-auto max-w-5xl space-y-6">
    <a class="text-sm underline" href="{{ route('internal-tasks.index') }}">Penugasan Internal</a>
    <header><h1 class="text-2xl font-semibold">{{ $task->title }}</h1><p class="mt-3 font-medium">{{ $task->status->label() }}</p></header>
    @include('service-master.feedback')
    <dl class="grid gap-4 border-y border-zinc-200 py-5 sm:grid-cols-2">
        <div><dt class="text-sm text-zinc-600">Pemberi tugas</dt><dd>{{ $task->issuer->name }}</dd></div><div><dt class="text-sm text-zinc-600">Admin yang ditugaskan</dt><dd>{{ $task->assignee->name }}</dd></div>
        <div><dt class="text-sm text-zinc-600">Kantor tujuan</dt><dd>{{ $task->destination_office }}</dd></div><div><dt class="text-sm text-zinc-600">Tenggat WIB</dt><dd>{{ $task->deadline?->format('d/m/Y') ?? 'Tidak ditentukan' }}</dd></div>
        @if($task->approved_at)<div><dt class="text-sm text-zinc-600">Disetujui WIB</dt><dd>{{ $task->approved_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} · Draf versi {{ $task->approvedFile->version }}</dd></div>@endif
        @if($task->delivered_at)<div><dt class="text-sm text-zinc-600">Diserahkan secara fisik WIB</dt><dd>{{ $task->delivered_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</dd></div>@endif
        @if($task->completed_at)<div><dt class="text-sm text-zinc-600">Selesai WIB</dt><dd>{{ $task->completed_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</dd></div>@endif
    </dl>
    <section><h2 class="text-xl font-semibold">Instruksi</h2><p class="mt-4 whitespace-pre-wrap break-words">{{ $task->instructions }}</p></section>
    @if($task->handover_note)<section><h2 class="text-xl font-semibold">Catatan penyerahan fisik</h2><p class="mt-4 whitespace-pre-wrap break-words">{{ $task->handover_note }}</p></section>@endif
    @can('start', $task)<form method="POST" action="{{ route('internal-tasks.transition', [$task, 'start']) }}">@csrf<flux:button type="submit" variant="primary">Mulai pengerjaan</flux:button></form>@endcan
    @can('upload', $task)<form method="POST" enctype="multipart/form-data" action="{{ route('internal-tasks.transition', [$task, 'upload']) }}" class="space-y-4 border-t border-zinc-200 pt-5">@csrf
        <h2 class="text-xl font-semibold">Unggah draf / revisi</h2><label class="block text-sm" for="task-draft">PDF lengkap, maksimal 20 MB</label><input id="task-draft" type="file" name="file" accept=".pdf" required>
        <flux:button type="submit">Simpan versi privat</flux:button>
    </form>@endcan
    @can('submit', $task)<form method="POST" action="{{ route('internal-tasks.transition', [$task, 'submit']) }}">@csrf<p class="mb-3 text-sm">Kirim versi draf terkini kepada pemberi tugas. Revisi memerlukan versi PDF baru.</p><flux:button type="submit" variant="primary">Kirim untuk ditinjau</flux:button></form>@endcan
    @can('revision', $task)<div class="grid gap-5 border-t border-zinc-200 pt-5 sm:grid-cols-2">
        <form method="POST" action="{{ route('internal-tasks.transition', [$task, 'revision']) }}" class="space-y-4">@csrf<flux:textarea name="notes" label="Alasan dan petunjuk revisi" required maxlength="10000" /><flux:button type="submit">Minta revisi</flux:button></form>
        <form method="POST" action="{{ route('internal-tasks.transition', [$task, 'approve']) }}" class="space-y-4">@csrf<flux:textarea name="notes" label="Catatan persetujuan (opsional)" maxlength="10000" /><p class="text-sm">Persetujuan mengunci identitas versi PDF. Penyerahan fisik dicatat oleh admin melalui tindakan terpisah.</p><flux:button type="submit" variant="primary">Setujui dokumen</flux:button></form>
    </div>@endcan
    @can('deliver', $task)<form method="POST" enctype="multipart/form-data" action="{{ route('internal-tasks.transition', [$task, 'deliver']) }}" class="space-y-4 border-t border-zinc-200 pt-5">@csrf
        <h2 class="text-xl font-semibold">Catat penyerahan fisik</h2><p class="text-sm">Catat setelah dokumen diserahkan langsung ke {{ $task->destination_office }}.</p>
        <flux:input name="delivered_at" type="datetime-local" step="1" label="Tanggal dan jam penyerahan (WIB)" :value="old('delivered_at', now('Asia/Jakarta')->format('Y-m-d\TH:i:s'))" required />
        <flux:textarea name="notes" label="Catatan serah terima (opsional)" maxlength="10000" />
        <div><label for="task-proof" class="mb-2 block text-sm">Bukti serah terima PDF (opsional, maksimal 20 MB)</label><input id="task-proof" name="file" type="file" accept=".pdf"></div>
        <flux:button type="submit" variant="primary">Catat penyerahan fisik</flux:button>
    </form>@endcan
    @can('complete', $task)<form method="POST" action="{{ route('internal-tasks.transition', [$task, 'complete']) }}">@csrf<flux:button type="submit" variant="primary">Selesaikan dan arsipkan surat keluar</flux:button></form>@endcan
    @if($task->outgoingEntry)<p><a class="underline" href="{{ route('administrative-archive.index', ['kind' => 'SURAT_KELUAR']) }}">Lihat arsip surat keluar</a></p>@endif
    <section class="space-y-4"><h2 class="text-xl font-semibold">Dokumen dan versi</h2><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b border-zinc-300"><th class="py-3 pr-4">Kategori / versi</th><th class="pr-4">Berkas</th><th class="pr-4">Pengunggah</th><th>Akses</th></tr></thead><tbody>@forelse($files as $file)<tr class="border-b border-zinc-200"><td class="py-4 pr-4">{{ ['INSTRUCTION' => 'Instruksi', 'DRAFT' => 'Draf', 'HANDOVER' => 'Bukti penyerahan'][$file->kind] }} · {{ $file->version }}{{ $file->id === $task->approved_file_id ? ' (disetujui)' : '' }}</td><td class="pr-4">{{ $file->original_name }}</td><td class="pr-4">{{ $file->uploader?->name ?? 'Akun tidak tersedia' }}</td><td><a class="underline" href="{{ route('internal-tasks.files.download', $file) }}">Unduh PDF</a></td></tr>@empty<tr><td colspan="4" class="py-5">Belum ada dokumen.</td></tr>@endforelse</tbody></table></div>{{ $files->links() }}</section>
    <section class="space-y-4"><h2 class="text-xl font-semibold">Riwayat penugasan</h2><ol class="divide-y divide-zinc-200">@foreach($histories as $history)<li class="py-4 text-sm"><p>{{ $history->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} · {{ $history->actor?->name ?? 'Akun tidak tersedia' }} · {{ $history->operation }} · {{ \App\Enums\InternalTaskStatus::from($history->to_status)->label() }}</p>@if($history->notes)<p class="mt-2 whitespace-pre-wrap break-words">{{ $history->notes }}</p>@endif</li>@endforeach</ol>{{ $histories->links() }}</section>
</div>
</x-layouts::app>

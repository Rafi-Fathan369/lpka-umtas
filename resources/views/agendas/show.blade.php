<x-layouts::app :title="$agenda->title">
<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('agendas.index') }}" class="text-sm underline">Agenda & Kalender</a>
    <div class="flex flex-wrap items-start justify-between gap-4"><h1 class="text-2xl font-semibold">{{ $agenda->title }}</h1>@can('update', $agenda)<flux:button :href="route('agendas.edit', $agenda)">Edit Agenda</flux:button>@endcan</div>
    @include('service-master.feedback')
    @if($sourceLink !== null)<p class="text-sm">Surat asal: <a class="underline" href="{{ $sourceLink['url'] }}">{{ $sourceLink['tracking_code'] }}</a>. Akses surat dan PDF diperiksa secara terpisah.</p>@endif
    <dl class="grid gap-4 border-y border-zinc-200 py-5 sm:grid-cols-2">
        <div><dt class="text-sm text-zinc-600">Jadwal</dt><dd class="mt-1">@include('agendas.schedule')</dd></div>
        <div><dt class="text-sm text-zinc-600">Kategori</dt><dd class="mt-1">{{ $agenda->category->label() }}</dd></div>
        <div><dt class="text-sm text-zinc-600">Lokasi</dt><dd class="mt-1">{{ $agenda->location ?: 'Belum ditentukan' }}</dd></div>
        <div><dt class="text-sm text-zinc-600">Bagian / akses</dt><dd class="mt-1">{{ $agenda->division?->name ?? 'LPKA' }} / {{ $agenda->visibility->label() }} / {{ $agenda->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
    </dl>
    @if($agenda->description)<div class="whitespace-pre-line break-words leading-relaxed">{{ $agenda->description }}</div>@endif
    <section class="space-y-4"><h2 class="text-xl font-semibold">Lampiran dan riwayat versi</h2>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b border-zinc-300"><th scope="col" class="py-3 pr-4">Versi</th><th scope="col" class="py-3 pr-4">Berkas</th><th scope="col" class="py-3 pr-4">Pengunggah / waktu WIB</th><th scope="col" class="py-3">Akses</th></tr></thead><tbody>@forelse($files as $file)<tr class="border-b border-zinc-200"><td class="py-4 pr-4">{{ $file->version }} {{ $file->is_current ? '(terkini)' : '' }}</td><td class="py-4 pr-4">{{ $file->original_name }}<p class="text-zinc-600">{{ number_format($file->file_size / 1024, 1) }} KB</p></td><td class="py-4 pr-4">{{ $file->uploader?->name ?? 'Akun tidak tersedia' }}<p class="text-zinc-600">{{ $file->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p></td><td class="py-4">@can('download', $file)<a class="underline" href="{{ route('agendas.files.download', $file) }}">Unduh versi {{ $file->version }}</a>@endcan</td></tr>@empty<tr><td colspan="4" class="py-5 text-zinc-600">Tidak ada lampiran yang dapat diakses.</td></tr>@endforelse</tbody></table></div>{{ $files->links() }}
        @can('update', $agenda)
            <form method="POST" enctype="multipart/form-data" action="{{ route('agendas.files.store', $agenda) }}" class="space-y-3">@csrf<label for="agenda-replacement" class="block text-sm">Unggah lampiran / versi baru (PDF, maksimal 20 MB)</label><input id="agenda-replacement" name="file" type="file" accept=".pdf" required class="w-full text-sm"><flux:button type="submit">Simpan versi privat</flux:button></form>
            @can('publish', $agenda)@if($agenda->currentFile)<form method="POST" action="{{ route('agendas.attachment.publish', $agenda) }}" class="space-y-3 border-t border-zinc-200 pt-4">@csrf @method('PUT')<input type="hidden" name="current_file_id" value="{{ $agenda->currentFile->id }}"><input type="hidden" name="attachment_is_public" value="{{ $agenda->attachment_is_public ? 0 : 1 }}"><p class="text-sm">Versi {{ $agenda->currentFile->version }} {{ $agenda->attachment_is_public ? 'disetujui untuk publik' : 'belum disetujui untuk publik' }}. Hanya versi terkini pada agenda publik aktif yang dapat diterbitkan.</p>@if($agenda->isPublished() || $agenda->attachment_is_public)<flux:button type="submit">{{ $agenda->attachment_is_public ? 'Cabut akses publik lampiran' : 'Setujui versi terkini untuk publik' }}</flux:button>@endif</form>@endif@endcan
        @endcan
    </section>
    @can('delete', $agenda)<form method="POST" action="{{ route('agendas.destroy', $agenda) }}" class="border-t border-zinc-200 pt-4">@csrf @method('DELETE')<p class="mb-3 text-sm text-zinc-600">Hanya agenda nonaktif tanpa riwayat lampiran yang dapat dihapus.</p><flux:button type="submit" variant="danger">Hapus Agenda</flux:button></form>@endcan
</div>
</x-layouts::app>

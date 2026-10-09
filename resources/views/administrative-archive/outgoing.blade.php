@if($outgoing !== null)
<section class="space-y-4 border-t border-zinc-300 pt-6">
    <h2 class="text-xl font-semibold">Surat keluar dari penugasan</h2>
    <p class="text-sm">Dokumen yang disetujui, sudah diserahkan secara fisik, dan diselesaikan. Akses mengikuti pemberi tugas serta admin yang ditugaskan.</p>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b border-zinc-300"><th class="py-3 pr-4">Surat / tugas sumber</th><th class="pr-4">Tujuan / admin</th><th class="pr-4">Penyerahan WIB</th><th class="pr-4">Selesai WIB</th><th>Dokumen disetujui</th></tr></thead><tbody>@forelse($outgoing as $entry)<tr class="border-b border-zinc-200"><td class="py-4 pr-4"><a class="underline" href="{{ route('internal-tasks.show', $entry->task) }}">{{ $entry->task->title }}</a></td><td class="pr-4">{{ $entry->task->destination_office }}<br>{{ $entry->task->assignee->name }}</td><td class="pr-4">{{ $entry->task->delivered_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td><td class="pr-4">{{ $entry->task->completed_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td><td><a class="underline" href="{{ route('internal-tasks.files.download', $entry->approvedFile) }}">Unduh versi {{ $entry->approvedFile->version }}</a></td></tr>@empty<tr><td colspan="5" class="py-6">Belum ada surat keluar dalam kewenangan Anda sesuai filter.</td></tr>@endforelse</tbody></table></div>
    {{ $outgoing->links() }}
</section>
@endif

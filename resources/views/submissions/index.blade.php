<x-layouts::app title="Pengajuan Saya">
    <div class="mx-auto max-w-5xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4"><flux:heading size="xl">Pengajuan saya</flux:heading><flux:button :href="route('submissions.create')" variant="primary">Buat pengajuan</flux:button></header>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300 dark:border-zinc-600"><tr><th class="py-3 pr-4">Pengajuan</th><th class="px-3">Layanan</th><th class="px-3">Status</th><th class="px-3">Dibuat</th></tr></thead><tbody>
            @forelse ($submissions as $submission)<tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3 pr-4"><a href="{{ route('submissions.show', $submission) }}" class="font-medium underline">{{ $submission->title }}</a><p class="mt-1 text-xs">{{ $submission->tracking_code }}</p></td><td class="px-3">{{ $submission->serviceType->name }}</td><td class="px-3">@include('submissions.status', ['status' => $submission->status])</td><td class="whitespace-nowrap px-3">{{ $submission->created_at->format('d/m/Y') }}</td></tr>
            @empty <tr><td colspan="4" class="py-6">Belum ada pengajuan.</td></tr> @endforelse
        </tbody></table></div>
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

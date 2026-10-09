<x-layouts::app title="Antrian Pemeriksaan">
    <div class="mx-auto max-w-6xl space-y-6">
        <header><flux:heading size="xl">Antrian pemeriksaan</flux:heading><p class="mt-2 text-sm">Pengajuan yang menunggu tindakan pada tahap dan bagian yang menjadi kewenangan Anda.</p></header>
        @include('service-master.feedback')
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300 dark:border-zinc-600"><tr><th class="py-3 pr-4">Pengajuan</th><th class="px-3">Layanan</th><th class="px-3">Bagian</th><th class="px-3">Tahap</th><th class="px-3">Status</th><th class="px-3">Dikirim</th></tr></thead><tbody>
        @forelse ($submissions as $submission)<tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3 pr-4"><a href="{{ route('submissions.show', $submission) }}" class="font-medium underline">{{ $submission->title }}</a><p class="mt-1 text-xs">{{ $submission->tracking_code }}</p></td><td class="px-3">{{ $submission->serviceType->name }}</td><td class="px-3">{{ $submission->division?->name ?? 'LPKA / tingkat lembaga' }}</td><td class="px-3">{{ $submission->currentWorkflowStep->name }}</td><td class="px-3">@include('submissions.status', ['status' => $submission->status])</td><td class="whitespace-nowrap px-3">{{ $submission->submitted_at?->format('d/m/Y') }}</td></tr>
        @empty <tr><td colspan="6" class="py-6">Tidak ada pengajuan yang menunggu tindakan.</td></tr>@endforelse
        </tbody></table></div>
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

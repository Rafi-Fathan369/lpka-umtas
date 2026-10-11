<x-layouts::app title="Notifikasi">
    <div class="dashboard-page mx-auto max-w-4xl space-y-6">
        <x-dashboard-heading>Notifikasi</x-dashboard-heading>
        <ol class="divide-y divide-zinc-200 dark:divide-zinc-700">@forelse ($notifications as $notification)<li class="flex flex-wrap items-start justify-between gap-4 py-4"><div><p class="font-medium">{{ $notification->data['message'] ?? 'Pembaruan pengajuan.' }}</p><p class="mt-1 text-xs">{{ $notification->created_at->format('d/m/Y H:i') }} · {{ $notification->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</p></div><form method="POST" action="{{ route('notifications.open', $notification->id) }}">@csrf<flux:button type="submit" size="sm">Buka</flux:button></form></li>@empty<li class="py-6 text-sm">Belum ada notifikasi.</li>@endforelse</ol>
        {{ $notifications->links() }}
    </div>
</x-layouts::app>

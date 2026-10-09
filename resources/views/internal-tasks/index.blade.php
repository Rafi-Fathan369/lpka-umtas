<x-layouts::app title="Penugasan Internal">
<div class="mx-auto max-w-6xl space-y-6">
    <header class="flex flex-wrap items-center justify-between gap-4"><h1 class="text-2xl font-semibold">Penugasan Internal</h1>@can('create', \App\Models\InternalTask::class)<flux:button :href="route('internal-tasks.create')" variant="primary">Buat penugasan</flux:button>@endcan</header>
    <p class="text-sm">Tugas ditujukan kepada satu admin. Persetujuan dokumen dan penyerahan fisik dicatat terpisah.</p>
    @include('service-master.feedback')
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div><label for="task-title" class="mb-2 block text-sm">Judul</label><input id="task-title" name="title" maxlength="100" value="{{ $filters['title'] ?? '' }}" class="rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="task-status" class="mb-2 block text-sm">Status</label><select id="task-status" name="status" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900"><option value="">Semua</option>@foreach(\App\Enums\InternalTaskStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
        <flux:button type="submit">Terapkan</flux:button>
    </form>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b border-zinc-300"><th class="py-3 pr-4">Penugasan / tujuan</th><th class="pr-4">Pemberi tugas / admin</th><th class="pr-4">Tenggat WIB</th><th>Status</th></tr></thead><tbody>@forelse($tasks as $task)<tr class="border-b border-zinc-200"><td class="py-4 pr-4"><a class="font-medium underline" href="{{ route('internal-tasks.show', $task) }}">{{ $task->title }}</a><p class="mt-1">{{ $task->destination_office }}</p></td><td class="pr-4">{{ $task->issuer->name }}<br>{{ $task->assignee->name }}</td><td class="pr-4">{{ $task->deadline?->format('d/m/Y') ?? 'Tidak ditentukan' }}</td><td>{{ $task->status->label() }}</td></tr>@empty<tr><td colspan="4" class="py-6">Belum ada tugas dalam kewenangan Anda.</td></tr>@endforelse</tbody></table></div>
    {{ $tasks->links() }}
    <a class="text-sm underline" href="{{ route('administrative-archive.index', ['kind' => 'SURAT_KELUAR']) }}">Arsip surat keluar</a>
</div>
</x-layouts::app>

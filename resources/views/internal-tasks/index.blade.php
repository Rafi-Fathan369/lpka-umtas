<x-layouts::app title="Penugasan Internal">
<div class="dashboard-page mx-auto max-w-6xl space-y-6">
    <header class="flex flex-wrap items-center justify-between gap-4"><x-dashboard-heading class="text-2xl font-semibold">Penugasan Internal</x-dashboard-heading>@can('create', \App\Models\InternalTask::class)<flux:button :href="route('internal-tasks.create')" variant="primary">Buat penugasan</flux:button>@endcan</header>
    <p class="text-sm">Tugas ditujukan kepada satu admin. Persetujuan dokumen dan penyerahan fisik dicatat terpisah.</p>
    @include('service-master.feedback')
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div><label for="task-title" class="mb-2 block text-sm">Judul</label><input id="task-title" name="title" maxlength="100" value="{{ $filters['title'] ?? '' }}" class="rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="task-status" class="mb-2 block text-sm">Status</label><select id="task-status" name="status" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900"><option value="">Semua</option>@foreach(\App\Enums\InternalTaskStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
        <flux:button type="submit">Terapkan</flux:button>
    </form>
    <div class="min-w-0"><x-dashboard-table mobile="records" label="Daftar penugasan internal"><table role="table" class="w-full text-left text-sm"><thead role="rowgroup"><tr role="row" class="border-b border-zinc-300"><th role="columnheader" scope="col" class="py-3 pr-4">Penugasan / tujuan</th><th role="columnheader" scope="col" class="pr-4">Pemberi tugas / admin</th><th role="columnheader" scope="col" class="pr-4">Tenggat WIB</th><th role="columnheader" scope="col">Status</th></tr></thead><tbody role="rowgroup">@forelse($tasks as $task)<tr role="row" class="border-b border-zinc-200"><td role="cell" class="py-4 pr-4"><a class="font-medium underline" href="{{ route('internal-tasks.show', $task) }}">{{ $task->title }}</a><p class="mt-1">{{ $task->destination_office }}</p></td><td role="cell" class="pr-4"><span class="dashboard-record-label" aria-hidden="true">Pemberi tugas / admin</span>{{ $task->issuer->name }}<br>{{ $task->assignee->name }}</td><td role="cell" class="pr-4"><span class="dashboard-record-label" aria-hidden="true">Tenggat WIB</span>{{ $task->deadline?->format('d/m/Y') ?? 'Tidak ditentukan' }}</td><td role="cell"><span class="dashboard-record-label" aria-hidden="true">Status</span>{{ $task->status->label() }}</td></tr>@empty<tr role="row"><td role="cell" colspan="4" class="py-6">Belum ada tugas dalam kewenangan Anda.</td></tr>@endforelse</tbody></table></x-dashboard-table></div>
    {{ $tasks->links() }}
    <a class="text-sm underline" href="{{ route('administrative-archive.index', ['kind' => 'SURAT_KELUAR']) }}">Arsip surat keluar</a>
</div>
</x-layouts::app>

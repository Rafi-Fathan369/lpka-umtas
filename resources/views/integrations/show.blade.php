<x-layouts::app title="Log integrasi">
<div class="dashboard-page mx-auto max-w-4xl space-y-6">
    <a href="{{ route('integrations.index') }}" class="text-sm underline">Kembali ke integrasi</a>
    <x-dashboard-heading class="text-2xl font-semibold">Log integrasi #{{ $log->id }}</x-dashboard-heading>
    <div class="border-y border-zinc-300 py-5">@include('integrations.log-summary')</div>
    <dl class="grid gap-5 text-sm sm:grid-cols-2">
        <div><dt class="text-zinc-500">Objek</dt><dd class="mt-1">{{ in_array($log->subject_type, ['User', 'Submission'], true) ? $log->subject_type : '—' }} {{ $log->subject_id }}</dd></div>
        <div><dt class="text-zinc-500">ID pemohon</dt><dd class="mt-1">{{ $log->requested_by ?? 'Sistem' }}</dd></div>
        <div><dt class="text-zinc-500">Mulai</dt><dd class="mt-1">{{ $log->started_at?->format('d/m/Y H:i:s') ?? 'Belum dimulai' }}</dd></div>
        <div><dt class="text-zinc-500">Selesai</dt><dd class="mt-1">{{ $log->finished_at?->format('d/m/Y H:i:s') ?? 'Belum selesai' }}</dd></div>
    </dl>
    <p class="text-xs text-zinc-500">Log ini hanya baca. Isi permintaan, respons, dan kredensial provider tidak ditampilkan.</p>
</div>
</x-layouts::app>

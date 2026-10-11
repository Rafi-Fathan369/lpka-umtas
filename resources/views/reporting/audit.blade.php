<x-layouts::app title="Audit aplikasi">
<div class="dashboard-page mx-auto max-w-6xl space-y-6">
    @include('reporting.navigation')
    <x-dashboard-heading class="text-2xl font-semibold">Audit aplikasi</x-dashboard-heading><p class="text-sm text-zinc-500">Catatan administratif hanya baca. Riwayat proses pengajuan tetap tersedia pada domain pengajuan.</p>
    @include('service-master.feedback')
    <form method="GET" class="grid gap-4 sm:grid-cols-3">
        @foreach(['date_from' => 'Mulai', 'date_to' => 'Selesai'] as $field => $label)
            <div><label for="audit-{{ $field }}" class="mb-2 block text-sm">{{ $label }}</label><input id="audit-{{ $field }}" type="date" name="{{ $field }}" value="{{ $filters[$field] ?? '' }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        @endforeach
        <div><label for="audit-event" class="mb-2 block text-sm">Peristiwa</label><select id="audit-event" name="event" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua</option>
            @foreach($events as $event)
                <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ $event }}</option>
            @endforeach
        </select></div>
        <div><label for="audit-actor" class="mb-2 block text-sm">ID akun pelaku</label><input id="audit-actor" type="number" min="1" name="actor_user_id" value="{{ $filters['actor_user_id'] ?? '' }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="audit-subject" class="mb-2 block text-sm">Jenis objek (contoh ReportArchive)</label><input id="audit-subject" name="subject_type" maxlength="80" value="{{ $filters['subject_type'] ?? '' }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="audit-division" class="mb-2 block text-sm">Bagian</label><select id="audit-division" name="division_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua</option>
            @foreach($divisions as $division)
                <option value="{{ $division->id }}" @selected((string) ($filters['division_id'] ?? '') === (string) $division->id)>{{ $division->name }}</option>
            @endforeach
        </select></div>
        <div class="flex gap-4 sm:col-span-3"><flux:button type="submit">Terapkan</flux:button><a class="self-center text-sm underline" href="{{ route('audit.index') }}">Reset</a></div>
    </form>
    <div class="min-w-0"><x-dashboard-table label="Log audit administratif"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-3 pr-4">Waktu</th><th scope="col" class="pr-4">Pelaku</th><th scope="col" class="pr-4">Peristiwa / objek</th><th scope="col" class="pr-4">Bagian</th><th scope="col">Informasi</th></tr></thead><tbody>
        @forelse($logs as $log)
            <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-4 pr-4 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td><td class="pr-4">{{ $log->actor?->name ?? 'Sistem / akun tidak tersedia' }}<br><span class="text-xs text-zinc-500">{{ $log->actor_user_id }}</span></td><td class="pr-4">{{ $log->event }}<br><span class="text-xs text-zinc-500">{{ $log->subject_type }} {{ $log->subject_id }}</span></td><td class="pr-4">{{ $log->division?->name ?? '—' }}</td><td>
                @foreach(app(\App\Services\Audit\AuditRecorder::class)->sanitize($log->metadata ?? []) as $key => $value)
                    <p class="text-xs">{{ $key }}: {{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : $value }}</p>
                @endforeach
            </td></tr>
        @empty
            <tr><td colspan="5" class="py-6">Tidak ada audit sesuai filter.</td></tr>
        @endforelse
    </tbody></table></x-dashboard-table></div>
    {{ $logs->links() }}
</div>
</x-layouts::app>

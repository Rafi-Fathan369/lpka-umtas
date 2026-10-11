<x-layouts::app title="Integrasi eksternal">
<div class="dashboard-page mx-auto max-w-6xl space-y-7">
    <div><x-dashboard-heading class="text-2xl font-semibold">Integrasi eksternal</x-dashboard-heading><p class="mt-3 text-sm leading-relaxed text-zinc-500">Provider kampus memerlukan dokumentasi dan konfigurasi resmi. Status konfigurasi bukan bukti koneksi berhasil. Login lokal dan proses layanan tetap tersedia.</p></div>
    @include('service-master.feedback')
    <div class="min-w-0"><x-dashboard-table label="Status integrasi eksternal"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-3 pr-4">Integrasi / driver</th><th scope="col" class="pr-4">Status</th><th scope="col" class="pr-4">Pelaksanaan terakhir</th><th scope="col">Berhasil terakhir</th></tr></thead><tbody>
        @foreach($states as $item)
            @php
                $state = $item['state'];
            @endphp
            <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-4 pr-4">{{ $state->name }}<br><span class="text-xs text-zinc-500">{{ $state->driver }}</span></td><td class="pr-4">{{ $state->enabled ? 'Diaktifkan' : 'Nonaktif' }}<br><span class="text-xs">{{ $state->configured ? 'Konfigurasi tersedia' : 'Belum dikonfigurasi' }}</span><p class="mt-1 max-w-sm text-xs text-zinc-500">{{ $state->reason }}</p></td><td class="pr-4">
                @if($item['last'])
                    @include('integrations.log-summary', ['log' => $item['last']])
                @else
                    Belum ada pelaksanaan
                @endif
            </td><td>{{ $item['successAt'] ?? '—' }}
                @if($item['lastFailure'])
                    <p class="mt-2 text-xs text-zinc-500">Kegagalan terakhir: {{ $item['lastFailure']->finished_at?->format('d/m/Y H:i') }}</p>
                    <p class="mt-1 text-xs">{{ \App\Services\Integrations\IntegrationLogRecorder::ERRORS[$item['lastFailure']->error_code ?? ''] ?? 'Kegagalan tercatat' }}</p>
                @endif
            </td></tr>
        @endforeach
    </tbody></table></x-dashboard-table></div>
    <p class="text-xs text-zinc-500">Antrean: integrations · Koneksi: {{ $queueMode }}. Status pekerja antrean tidak dipantau oleh halaman ini.</p>
    @if(collect($states)->contains(fn ($item) => in_array($item['state']->key, ['siakad', 'tracer'], true) && $item['state']->enabled))
        <section class="border-t border-zinc-300 pt-6"><h2 class="text-lg font-medium">Pemeriksaan profil</h2><p class="mt-2 text-sm text-zinc-500">Pemeriksaan menggunakan NIM pada akun dan hanya mencatat apakah profil ditemukan.</p>
            <form method="POST" action="{{ route('integrations.sync') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                @csrf
                <input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div><label for="sync-integration" class="mb-2 block text-sm">Provider</label><select id="sync-integration" name="integration" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800">
                    @foreach($states as $item)
                        @if(in_array($item['state']->key, ['siakad', 'tracer'], true) && $item['state']->enabled)
                            <option value="{{ $item['state']->key }}">{{ $item['state']->name }}</option>
                        @endif
                    @endforeach
                </select></div>
                <div><label for="sync-user" class="mb-2 block text-sm">ID akun</label><input id="sync-user" name="user_id" type="number" min="1" required class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
                <div class="flex items-end"><flux:button type="submit">Minta pemeriksaan</flux:button></div>
            </form>
        </section>
    @endif
    <section class="space-y-5 border-t border-zinc-300 pt-6"><h2 class="text-lg font-medium">Log pelaksanaan</h2>
        <form method="GET" class="grid gap-4 sm:grid-cols-3">
            <div><label for="log-integration" class="mb-2 block text-sm">Integrasi</label><select id="log-integration" name="integration" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua</option>
                @foreach(\App\Services\Integrations\IntegrationRegistry::NAMES as $key => $name)
                    <option value="{{ $key }}" @selected(($filters['integration'] ?? '') === $key)>{{ $name }}</option>
                @endforeach
            </select></div>
            <div><label for="log-status" class="mb-2 block text-sm">Status</label><select id="log-status" name="status" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua</option>
                @foreach(['PENDING', 'SUCCESS', 'FAILED', 'SKIPPED'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select></div>
            <div><label for="log-operation" class="mb-2 block text-sm">Operasi</label><select id="log-operation" name="operation" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Semua</option>
                @foreach(array_merge(...array_values(\App\Services\Integrations\IntegrationLogRecorder::OPERATIONS)) as $operation)
                    <option value="{{ $operation }}" @selected(($filters['operation'] ?? '') === $operation)>{{ $operation }}</option>
                @endforeach
            </select></div>
            @foreach(['date_from' => 'Tanggal mulai', 'date_to' => 'Tanggal selesai'] as $field => $label)
                <div><label for="log-{{ $field }}" class="mb-2 block text-sm">{{ $label }}</label><input id="log-{{ $field }}" name="{{ $field }}" type="date" value="{{ $filters[$field] ?? '' }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
            @endforeach
            <div class="flex items-end gap-4"><flux:button type="submit">Terapkan</flux:button><a class="self-center text-sm underline" href="{{ route('integrations.index') }}">Reset</a></div>
        </form>
        <div class="min-w-0"><x-dashboard-table label="Log pelaksanaan integrasi"><table class="w-full text-left text-sm"><thead class="border-b border-zinc-300"><tr><th scope="col" class="py-3 pr-4">Waktu / ID</th><th scope="col" class="pr-4">Operasi / hasil</th><th scope="col">Detail</th></tr></thead><tbody>
            @forelse($logs as $log)
                <tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-4 pr-4 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}<br><span class="text-xs text-zinc-500">{{ $log->id }}</span></td><td class="pr-4">@include('integrations.log-summary')</td><td><a class="underline" href="{{ route('integrations.logs.show', $log) }}">Lihat log</a></td></tr>
            @empty
                <tr><td colspan="3" class="py-6">Belum ada log sesuai filter.</td></tr>
            @endforelse
        </tbody></table></x-dashboard-table></div>
        {{ $logs->links() }}
    </section>
</div>
</x-layouts::app>

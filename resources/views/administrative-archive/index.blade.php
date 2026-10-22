<x-layouts::app title="Arsip Administrasi">
    <div class="dashboard-page av3-page mx-auto max-w-6xl space-y-6">
        <header class="v4-archive-intro"><flux:icon.archive-box class="size-8" /><div><x-dashboard-heading>Arsip administrasi</x-dashboard-heading><p class="mt-2 text-sm">LPJ selesai dan SK resmi yang terbit dari pengajuan. Setiap baris merujuk versi berkas asli yang disimpan privat.</p></div></header>
        @include('service-master.feedback')
        <form method="GET" class="v4-filter-panel grid gap-3 border-y border-zinc-200 py-5 sm:grid-cols-2 lg:grid-cols-4 dark:border-zinc-700">
            <flux:select name="kind" label="Jenis dokumen"><option value="">Semua jenis</option>@foreach (\App\Enums\AdministrativeDocumentKind::cases() as $kind)<option value="{{ $kind->value }}" @selected(($filters['kind'] ?? '') === $kind->value)>{{ $kind->label() }}</option>@endforeach</flux:select>
            <flux:input name="year" type="number" label="Tahun dokumen" min="1900" max="9999" :value="$filters['year'] ?? ''" />
            <flux:select name="division_id" label="Bagian pengajuan"><option value="">Semua dalam akses</option>@foreach($divisions as $division)<option value="{{ $division->id }}" @selected(($filters['division_id'] ?? '') == $division->id)>{{ $division->code }} — {{ $division->name }}</option>@endforeach</flux:select>
            <flux:select name="ormawa_id" label="ORMAWA"><option value="">Semua ORMAWA</option>@foreach ($ormawas as $ormawa)<option value="{{ $ormawa->id }}" @selected(($filters['ormawa_id'] ?? '') == $ormawa->id)>{{ $ormawa->name }}</option>@endforeach</flux:select>
            <flux:input name="title" label="Judul / kegiatan" maxlength="100" :value="$filters['title'] ?? ''" />
            <flux:input name="submitter" label="Nama pengaju" maxlength="100" :value="$filters['submitter'] ?? ''" />
            <flux:select name="status" label="Status pengajuan"><option value="">Semua yang diarsipkan</option><option value="APPROVED" @selected(($filters['status'] ?? '') === 'APPROVED')>Proposal disetujui</option><option value="COMPLETED" @selected(($filters['status'] ?? '') === 'COMPLETED')>Selesai</option></flux:select>
            <flux:select name="is_active" label="Status indeks"><option value="1" @selected(($filters['is_active'] ?? '1') == '1')>Aktif</option><option value="0" @selected(($filters['is_active'] ?? '1') == '0')>Nonaktif</option></flux:select>
            <div class="flex items-end gap-3"><flux:button type="submit">Terapkan</flux:button><a class="text-sm underline" href="{{ route('administrative-archive.index') }}">Reset</a></div>
        </form>
        @include('administrative-archive.outgoing')
        <p class="av3-muted">Filter bagian berlaku untuk arsip pengajuan. Surat keluar dari penugasan tidak memiliki bagian dan hanya terlihat oleh pemberi serta penerima tugas yang berwenang.</p>
        <div class="min-w-0"><x-dashboard-table label="Arsip Proposal, LPJ dan dokumen administratif"><table class="av3-table w-full text-left text-sm">
            <thead><tr class="border-b"><th scope="col" class="py-3 pe-4">Dokumen / tanggal</th><th scope="col" class="pe-4">Kegiatan / pengaju</th><th scope="col" class="pe-4">Bagian / ORMAWA</th><th scope="col" class="pe-4">Versi</th><th scope="col">Tindakan</th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">@forelse ($entries as $entry)
                @php($file = $entry->sourceFile ?? $entry->outputFile)
                <tr><td class="py-3 pe-4"><span class="v4-service-icon"><flux:icon.document-text class="size-5" /></span>{{ $entry->kind->label() }}<p>{{ $entry->document_date->format('d/m/Y') }}</p>@if ($entry->outputFile)<p>{{ $entry->outputFile->document_number }}</p>@endif</td>
                    <td class="pe-4">{{ $entry->submission->title }}<p>{{ $entry->submission->submitter_label }}</p><p>@include('submissions.status', ['status' => $entry->submission->status])</p>
                        @if($entry->submission->proposalFollowUp?->lpj) @can('view', $entry->submission->proposalFollowUp->lpj)<a class="block underline text-xs" href="{{ route('submissions.show', $entry->submission->proposalFollowUp->lpj) }}">LPJ terhubung</a>@endcan @endif
                        @if($entry->submission->parentProposalLink) @can('view', $entry->submission->parentProposalLink->proposal)<a class="block underline text-xs" href="{{ route('submissions.show', $entry->submission->parentProposalLink->proposal) }}">Proposal asal</a>@endcan @endif
                    </td>
                    <td class="pe-4">{{ $entry->submission->division?->name ?? 'LPKA / tingkat lembaga' }}<p>{{ $entry->submission->ormawa?->name ?? 'Tanpa ORMAWA' }}</p></td>
                    <td class="pe-4">{{ $file->version }} ({{ $file->is_current ? 'terkini' : 'sebelumnya' }})</td>
                    <td class="space-y-2 py-3"><a class="av3-button av3-button-soft" href="{{ route('administrative-archive.download', $entry) }}">Unduh versi ini</a><a class="block underline" href="{{ route('submissions.show', $entry->submission) }}">Pengajuan sumber</a>
                        @can('update', $entry)<form method="POST" action="{{ route('administrative-archive.update', $entry) }}" data-confirm-message="Ubah status indeks arsip administratif ini?" onsubmit="return confirm('Ubah status indeks arsip administratif ini?')">@csrf @method('PUT')<input type="hidden" name="is_active" value="{{ $entry->is_active ? '0' : '1' }}"><button type="submit" class="underline">{{ $entry->is_active ? 'Nonaktifkan indeks' : 'Aktifkan indeks' }}</button></form>@endcan
                    </td>
                </tr>@empty<tr><td colspan="5"><x-management-empty title="Tidak ada arsip yang sesuai" description="Pilih tahun, jenis dokumen atau kata pencarian lain. Dokumen historis tetap tersimpan privat." /></td></tr>@endforelse
            </tbody>
        </table></x-dashboard-table></div>
        {{ $entries->links() }}
    </div>
</x-layouts::app>

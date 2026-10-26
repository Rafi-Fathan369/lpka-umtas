<div class="min-w-0"><x-dashboard-table mobile="records" label="Arsip dokumen administratif"><table class="av3-table w-full text-left text-sm" role="table">
    <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Pengajuan / pemohon</th><th role="columnheader" scope="col">Dokumen</th><th role="columnheader" scope="col">Tanggal arsip</th><th role="columnheader" scope="col">Bagian</th><th role="columnheader" scope="col">Tindakan</th></tr></thead>
    <tbody role="rowgroup">@forelse($entries as $entry)
        @php($file = $entry->sourceFile ?? $entry->outputFile)
        <tr role="row">
            <td role="cell"><a class="av3-link font-semibold" href="{{ route('submissions.show', $entry->submission) }}">{{ $entry->submission->title }}</a><p class="text-xs text-zinc-500">{{ $entry->submission->submitter_label ?: ($entry->submission->user?->name ?: $entry->submission->guest_name) }}</p><p class="text-xs text-zinc-500">{{ $entry->submission->tracking_code }}</p></td>
            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Dokumen</span><strong>{{ $entry->submission->serviceType->name }}</strong><p>{{ $entry->kind->label() }}</p><p class="archive-file-name text-xs text-zinc-500">{{ $file?->original_name }}</p><p class="text-xs text-zinc-500">Versi {{ $file?->version }} · {{ $file?->is_current ? 'Terkini' : 'Sebelumnya' }}</p>@if($entry->outputFile)<p class="text-xs">{{ $entry->outputFile->document_number }}</p>@endif</td>
            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Tanggal arsip</span><time datetime="{{ $entry->document_date->format('Y-m-d') }}">{{ $entry->document_date->format('d/m/Y') }}</time><p class="text-xs">@include('submissions.status', ['status' => $entry->submission->status])</p></td>
            <td role="cell"><span class="dashboard-record-label" aria-hidden="true">Bagian</span>{{ $entry->submission->division?->name ?? 'LPKA / tingkat lembaga' }}@if($entry->submission->ormawa)<p class="text-xs text-zinc-500">{{ $entry->submission->ormawa->name }}</p>@endif</td>
            <td role="cell"><div class="archive-row-actions"><a class="av3-button av3-button-soft" href="{{ route('administrative-archive.download', $entry) }}">Unduh asli</a>
                @if($entry->sourceFile?->latestEndorsement)<a class="av3-link" href="{{ route('submissions.endorsed.download', $entry->sourceFile->latestEndorsement) }}">Salinan bertanda tangan</a>@endif
                <a class="av3-link" href="{{ route('submissions.show', $entry->submission) }}">Lihat pengajuan</a>
                @can('update', $entry)<form method="POST" action="{{ route('administrative-archive.update', $entry) }}" data-confirm-message="Ubah tampilan arsip ini? Dokumen dan riwayat tetap tersimpan." onsubmit="return confirm('Ubah tampilan arsip ini? Dokumen dan riwayat tetap tersimpan.')">@csrf @method('PUT')<input type="hidden" name="is_active" value="{{ $entry->is_active ? '0' : '1' }}"><button type="submit" class="av3-link">{{ $entry->is_active ? 'Sembunyikan dari daftar' : 'Tampilkan kembali' }}</button></form>@endcan
            </div></td>
        </tr>
    @empty<tr role="row"><td role="cell" colspan="5" class="archive-empty"><strong>Belum ada arsip yang sesuai.</strong><p>Coba ubah pencarian atau filter. Dokumen yang sudah disimpan tetap dipertahankan.</p></td></tr>@endforelse</tbody>
</table></x-dashboard-table></div>
{{ $entries->links() }}

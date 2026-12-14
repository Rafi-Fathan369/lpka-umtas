@if ($submission->form_profile === \App\Enums\ServiceFormProfile::ORMAWA_SK && $submission->status === 'COMPLETED')
    <section class="space-y-4 border-y border-zinc-200 py-5 dark:border-zinc-700">
        <h2 class="text-lg font-semibold">SK resmi terbit</h2>
        <p class="text-sm">Dokumen resmi dari petugas LPKA. Pemohon dapat mengunduh versi terkini setelah petugas merilisnya.</p>
        <div class="min-w-0"><x-dashboard-table label="Dokumen SK resmi"><table class="w-full text-left text-sm">
            <thead><tr class="border-b"><th scope="col" class="py-2">Nomor / tanggal</th><th scope="col" class="px-3">Versi</th><th scope="col" class="px-3">Berkas</th><th scope="col" class="px-3">Rilis</th></tr></thead>
            <tbody>@forelse ($outputs as $output)<tr class="border-b">
                <td class="py-3">{{ $output->document_number }}<p>{{ $output->document_date->format('d/m/Y') }}</p></td>
                <td class="px-3">{{ $output->version }} ({{ $output->is_current ? 'terkini' : 'sebelumnya' }})</td>
                <td class="px-3"><a class="underline" href="{{ route('submissions.outputs.download', $output) }}">{{ $output->original_name }}</a></td>
                <td class="px-3">{{ $output->is_released ? 'Dirilis' : 'Belum dirilis' }}
                    @can('release', $output)<form method="POST" action="{{ route('submissions.outputs.release', $output) }}" data-confirm-message="Ubah akses dokumen resmi untuk pemohon?" onsubmit="return confirm('Ubah akses dokumen resmi untuk pemohon?')">@csrf @method('PUT')<input type="hidden" name="is_released" value="{{ $output->is_released ? '0' : '1' }}"><button type="submit" class="underline">{{ $output->is_released ? 'Tarik rilis' : 'Rilis ke pemohon' }}</button></form>@endcan
                </td>
            </tr>@empty<tr><td colspan="4" class="py-3">Belum ada SK yang tersedia untuk Anda.</td></tr>@endforelse</tbody>
        </table></x-dashboard-table></div>
        {{ $outputs->links() }}
        @can('create', [\App\Models\SubmissionOutputFile::class, $submission])
            <form method="POST" enctype="multipart/form-data" action="{{ route('submissions.outputs.store', $submission) }}" class="space-y-3" data-confirm-message="Simpan versi SK resmi sesuai metadata dan pilihan rilis ini?" onsubmit="return confirm('Simpan versi SK resmi sesuai metadata dan pilihan rilis ini?')">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2"><flux:input name="document_number" label="Nomor SK" required maxlength="255" /><flux:input name="document_date" type="date" label="Tanggal SK" required /></div>
                <label for="issued-sk" class="block text-sm font-medium">PDF SK resmi, maksimal 20 MB</label>
                <input id="issued-sk" type="file" name="file" accept=".pdf" required class="block w-full text-sm">
                <input type="hidden" name="is_released" value="0">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_released" value="1">Rilis versi ini kepada pemohon</label>
                <flux:button type="submit">Simpan versi SK resmi</flux:button>
                <p class="text-sm">Versi sebelumnya tetap tersimpan. Pastikan PDF ini telah disetujui institusi; aplikasi tidak menghasilkan atau menandatangani SK.</p>
            </form>
        @endcan
    </section>
@endif

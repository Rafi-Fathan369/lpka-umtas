@php
    $historyLabels = [
        'CREATED' => 'Pengajuan dibuat', 'FILE_UPLOADED' => 'Versi dokumen diunggah',
        'SUBMITTED' => 'Pengajuan dikirim', 'ADMIN_VERIFIED' => 'Verifikasi administrasi selesai',
        'REVISION_REQUESTED' => 'Pemohon diminta melakukan revisi', 'REVISION_UPLOADED' => 'Dokumen revisi diunggah',
        'REVISED' => 'Revisi lengkap dan dikirim untuk ditinjau', 'APPROVED' => 'Tahap pengajuan disetujui',
        'REJECTED' => 'Pengajuan ditolak', 'COMPLETED' => 'Pengajuan selesai',
        'DOCUMENT_ENDORSED' => 'Salinan bertanda tangan Kepala LPKA disimpan',
        'DRAFT_METADATA_UPDATED' => 'Data draf diperbarui',
        'SUBMISSION_OUTPUT_UPLOADED' => 'SK resmi dilampirkan',
        'SUBMISSION_OUTPUT_REPLACED' => 'Versi baru SK resmi dilampirkan',
        'SUBMISSION_OUTPUT_RELEASE_CHANGED' => 'Ketersediaan SK untuk pemohon diperbarui',
    ];
@endphp
<ol class="divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
    @foreach ($submission->histories as $history)
        <li class="flex flex-wrap justify-between gap-2 py-3"><span>{{ $historyLabels[$history->action] ?? $history->action }}</span><time>{{ $history->created_at->format('d/m/Y H:i') }}</time></li>
    @endforeach
</ol>

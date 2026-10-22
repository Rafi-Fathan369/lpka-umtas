@php
    $historyLabels = [
        'PROPOSAL_ROUTED' => 'Jalur penerusan Proposal ditetapkan',
        'PDF_REVIEW_SUBMITTED' => 'Review dokumen dan tindakan pemeriksa tersimpan',
        'ADMIN_FOLLOW_UP_UPDATED' => 'Tindak lanjut administrasi diperbarui',
        'ACTIVITY_COMPLETION_CONFIRMED' => 'Tanggal selesai kegiatan dikonfirmasi',
        'ACTIVITY_DATE_CORRECTION_REQUESTED' => 'Perbaikan tanggal kegiatan diminta',
        'ACTIVITY_COMPLETION_VERIFIED' => 'Tanggal kegiatan dan tenggat LPJ diverifikasi',
        'PROPOSAL_LPJ_LINKED' => 'LPJ dikirim dan dihubungkan ke proposal',
        'LINKED_LPJ_ACCEPTED' => 'LPJ diterima dan arsip terhubung',
        'CREATED' => 'Pengajuan dibuat', 'FILE_UPLOADED' => 'Versi dokumen diunggah',
        'SUBMITTED' => 'Pengajuan dikirim', 'ADMIN_VERIFIED' => 'Verifikasi administrasi selesai',
        'REVISION_REQUESTED' => 'Pemohon diminta melakukan revisi', 'REVISION_UPLOADED' => 'Dokumen revisi diunggah',
        'REVISED' => 'Revisi lengkap dan dikirim untuk ditinjau', 'APPROVED' => 'Tahap pengajuan disetujui',
        'REJECTED' => 'Pengajuan ditolak', 'COMPLETED' => 'Pengajuan selesai',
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

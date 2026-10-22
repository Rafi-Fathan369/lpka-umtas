@php
    $message = 'Menunggu pemeriksaan.';
    $target = null; $targetLabel = null;
    if($submission->status === 'DRAFT') {
        $message = 'Lengkapi informasi dan dokumen, lalu kirim Proposal.';
        $target='summary'; $targetLabel='Lengkapi draf';
    } elseif($submission->status === 'REVISION_REQUIRED') {
        $message = auth()->user()->hasRole('mahasiswa') ? 'Perbaiki dokumen sesuai catatan pemeriksa.' : 'Menunggu mahasiswa mengunggah dokumen perbaikan.';
        $target='documents'; $targetLabel='Lihat dokumen & koreksi';
    } elseif($submission->status === 'REJECTED') {
        $message = 'Proposal ditolak. Lihat catatan keputusan pemeriksa.'; $target='notes'; $targetLabel='Lihat catatan';
    } elseif($submission->status === 'APPROVED') {
        $message = $isAdmin && $hasPendingTasks ? 'Proposal sudah ACC. Selesaikan tindak lanjut administratif.' : 'Proposal sudah disetujui.';
        if(auth()->user()->hasRole('mahasiswa') && $submission->proposalFollowUp) {
            $message = match($submission->proposalFollowUp->stage()) {
                'verification' => 'Tanggal selesai kegiatan menunggu verifikasi Super Admin.',
                'upload','due_soon' => 'Tanggal kegiatan sudah diverifikasi. Unggah LPJ sesuai tenggat.',
                'late' => 'LPJ terlambat. Anda tetap dapat mengunggahnya melalui Proposal ini.',
                'review' => 'LPJ sudah dikirim dan sedang diperiksa.',
                'revision' => 'Perbaiki LPJ sesuai catatan pemeriksa.',
                'rejected' => 'LPJ ditolak. Baca catatan hasil pemeriksaan.',
                'complete' => 'LPJ diterima. Arsip kegiatan sudah lengkap.',
                default => $submission->proposalFollowUp->confirmation_status === 'CORRECTION' ? 'Perbaiki tanggal selesai aktual sesuai catatan Admin.' : 'Proposal sudah ACC. Konfirmasi tanggal selesai aktual setelah kegiatan berlangsung.',
            };
        }
        if($isAdmin && $hasPendingTasks) { $target='actions'; $targetLabel='Buka tindak lanjut'; }
        if($isAdmin && $submission->proposalFollowUp?->confirmation_status === 'PENDING') { $message='Verifikasi tanggal selesai kegiatan yang dikonfirmasi mahasiswa.'; $target='summary'; $targetLabel='Verifikasi tanggal'; }
    } elseif($v5->holding($submission)) {
        $message = $isAdmin ? 'Koordinasikan permintaan Kepala LPKA dan catat penyelesaiannya.' : 'Menunggu koordinasi Super Admin. Pemeriksaan dilanjutkan setelah permintaan dipenuhi.';
        if($isAdmin) { $target='actions'; $targetLabel='Koordinasikan permintaan'; }
    } elseif(auth()->user()->can('actOnCurrentStep',$submission)) {
        $message = $isAdmin ? 'Proposal menunggu penerusan Anda.' : ($v5->head(auth()->user(),$submission) ? 'Silakan periksa dokumen dan pilih keputusan.' : 'Periksa dokumen, lalu teruskan ke Kepala LPKA.');
        $target=$v5->head(auth()->user(),$submission) ? 'documents':'actions'; $targetLabel=$target==='documents' ? 'Buka workspace PDF':'Buka tindakan';
    } elseif($submission->currentWorkflowStep) {
        $message = 'Proposal sedang diperiksa '.(['super_admin'=>'Super Admin','kepala_bagian'=>'Kepala Bagian','kepala_lpka'=>'Kepala LPKA'][$submission->currentWorkflowStep->role_key] ?? 'pemeriksa').'.';
    }
@endphp
<aside class="v5-next-action" aria-label="Yang Perlu Dilakukan Sekarang"><div class="v5-next-icon"><x-sidebar-icon name="workflow"/></div><div><h2>Yang Perlu Dilakukan Sekarang</h2><p>{{ $message }}</p></div>@if($target)<a class="av3-button av3-button-soft" href="#v5-{{ $target }}" data-v5-jump="{{ $target }}">{{ $targetLabel }}</a>@endif</aside>

@php
    $followUp = $submission->proposalFollowUp;
    $lpj = $followUp?->lpj;
    $stage = $followUp?->stage();
    $stageLabel = \App\Models\ProposalFollowUp::labels()[$stage] ?? 'Proposal';
    $stepIndex = $lpj ? ($lpj->status === 'COMPLETED' ? 5 : 4) : ($followUp->confirmation_status === 'VERIFIED' ? 3 : ($followUp->confirmation_status === 'PENDING' ? 2 : ($submission->status === 'APPROVED' ? 1 : 0)));
    $tone = in_array($stage, ['late', 'rejected', 'proposal_rejected']) ? 'danger' : (in_array($stage, ['due_soon', 'revision', 'proposal_revision']) ? 'warning' : ($stage === 'complete' ? 'success' : 'info'));
@endphp
<section class="plj-panel plj-{{ $tone }}" aria-label="Perjalanan Proposal dan LPJ">
    <div class="plj-heading">
        <div><p class="plj-eyebrow">PROPOSAL & LAPORAN KEGIATAN</p><h2>Satu kegiatan, satu perjalanan.</h2><p class="plj-lead">Dari persetujuan proposal hingga laporan pertanggungjawaban.</p><span class="plj-badge">{{ $stageLabel }}</span>@if($lpj && $followUp->isLate()) <span class="plj-badge plj-danger">Dikirim terlambat</span>@endif</div>
        <svg class="plj-art" viewBox="0 0 180 140" fill="none" aria-hidden="true"><rect x="27" y="18" width="89" height="110" rx="9" fill="currentColor" opacity=".09"/><path d="M42 105V22a7 7 0 0 1 7-7h61l24 24v66a7 7 0 0 1-7 7H49a7 7 0 0 1-7-7Z" fill="white" stroke="currentColor" stroke-width="3"/><path d="M109 16v24h24M59 55h55M59 69h34M59 83h24" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><circle cx="130" cy="101" r="26" fill="currentColor"/><path d="m117 101 9 9 17-19" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <ol class="plj-journey" aria-label="Tahap Proposal dan LPJ">
        @foreach (['Persetujuan proposal', 'Kegiatan selesai', 'Verifikasi tanggal', 'Unggah LPJ', 'Pemeriksaan LPJ', 'Arsip terhubung'] as $journeyLabel)
            <li class="{{ $stage === 'complete' || $loop->index < $stepIndex ? 'is-done' : ($loop->index === $stepIndex ? 'is-current' : '') }}" @if($loop->index === $stepIndex && $stage !== 'complete') aria-current="step" @endif><span class="plj-node">@if($stage === 'complete' || $loop->index < $stepIndex)<flux:icon.check class="size-4"/>@else{{ $loop->iteration }}@endif</span><span>{{ $journeyLabel }}</span></li>
        @endforeach
    </ol>
    <progress class="plj-progress" value="{{ $stepIndex }}" max="5" aria-label="Progres perjalanan Proposal dan LPJ">{{ $stepIndex }} dari 5 tahap</progress>
    <div class="plj-body">
        <div class="plj-deadline">
            <flux:icon.calendar-days class="size-6"/><div><h3>Tenggat LPJ · H+{{ $followUp->deadline_days }}</h3>
            @if ($followUp->due_at)
                <strong>{{ $followUp->due_at->setTimezone('Asia/Jakarta')->format('d M Y') }} <small>23.59 WIB</small></strong>
                @if(!$lpj)<p data-lpj-countdown="{{ $followUp->due_at->toIso8601String() }}">{{ $followUp->isLate() ? 'Terlambat — LPJ tetap dapat diunggah.' : 'Segera siapkan dan unggah LPJ.' }}</p>@else<p>{{ $followUp->isLate() ? 'LPJ dikirim setelah tenggat.' : 'LPJ dikirim tepat waktu.' }} Revisi menyimpan seluruh versi.</p>@endif
                <p class="plj-help">Tanggal selesai terverifikasi: {{ $followUp->actual_end_date->format('d/m/Y') }}. Dihitung dalam hari kalender.</p>
            @else<strong>Menunggu tanggal terverifikasi</strong><p class="plj-help">{{ $followUp->deadline_days }} hari setelah tanggal selesai aktual, pukul 23.59 WIB. Bukan dari tanggal persetujuan atau verifikasi.</p>@endif</div>
        </div>
        <div class="plj-action">
            @if ($followUp->correction_reason)<div class="plj-feedback"><h3>Perbaiki tanggal kegiatan</h3><p>{{ $followUp->correction_reason }}</p></div>@endif
            @can('confirmActivity', $submission)
                <form method="POST" action="{{ route('submissions.activity', $submission) }}" class="space-y-3">@csrf<input type="hidden" name="operation" value="confirm"><flux:input type="date" name="actual_end_date" label="Tanggal selesai aktual" :value="old('actual_end_date', $followUp->actual_end_date?->format('Y-m-d'))" :max="\Carbon\CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d')" required/><button class="plj-button" type="submit"><flux:icon.check-circle class="size-5"/>Konfirmasi Kegiatan Selesai</button></form>
            @endcan
            @can('verifyActivity', $submission)
                <p class="plj-help">Tanggal yang dikonfirmasi mahasiswa</p><strong>{{ $followUp->actual_end_date?->format('d/m/Y') }}</strong>
                <form method="POST" action="{{ route('submissions.activity', $submission) }}" class="mt-3 space-y-3" data-confirm-message="Simpan pemeriksaan tanggal selesai kegiatan ini?">@csrf<input type="hidden" name="actual_end_date" value="{{ $followUp->actual_end_date?->format('Y-m-d') }}"><flux:textarea name="reason" label="Alasan jika meminta perbaikan" rows="2" maxlength="2000"/><div class="plj-actions">@if($followUp->confirmation_status === 'PENDING')<button class="plj-button" name="operation" value="verify" type="submit">Verifikasi tanggal</button>@endif<button class="plj-button plj-button-soft" name="operation" value="correct" type="submit">Minta perbaikan tanggal</button></div></form>
            @endcan
            @can('uploadLpj', $submission)
                <form method="POST" enctype="multipart/form-data" action="{{ route('submissions.lpj.store', $submission) }}" class="plj-upload space-y-3">@csrf<label for="linked-lpj-file"><flux:icon.arrow-up-tray class="size-5"/><strong>Unggah LPJ kegiatan</strong><span>Satu PDF, maksimal 20 MB atau batas layanan. Tetap diterima jika terlambat.</span></label><input id="linked-lpj-file" name="file" type="file" accept="application/pdf,.pdf" required/><button class="plj-button" type="submit">Kirim LPJ untuk diperiksa<flux:icon.arrow-right class="size-4"/></button></form>
            @endcan
            @if($followUp->confirmation_status === 'PENDING' && !auth()->user()->can('verifyActivity', $submission))<p class="plj-feedback">Tanggal {{ $followUp->actual_end_date->format('d/m/Y') }} menunggu verifikasi Super Admin.</p>@endif
            @if($submission->status !== 'APPROVED')<p class="plj-help">Konfirmasi kegiatan tersedia setelah persetujuan akhir proposal. {{ $submission->status === 'REJECTED' ? 'Proposal ini ditolak.' : 'Ikuti tahapan pemeriksaan yang berlaku.' }}</p>@endif
        </div>
    </div>
    @if($lpj)
        @can('view', $lpj)
            <div class="plj-linked"><div class="plj-linked-heading"><div><p class="plj-eyebrow">LPJ TERHUBUNG · {{ $lpj->tracking_code }}</p><h3>{{ $lpj->title }}</h3><x-submission-status :status="$lpj->status"/></div><a class="plj-button plj-button-soft" href="{{ route('submissions.show', $lpj) }}">Buka pemeriksaan & riwayat LPJ<flux:icon.arrow-up-right class="size-4"/></a></div>
            <ul class="plj-files">@foreach($lpj->files as $lpjFile) @can('download', $lpjFile)<li><flux:icon.document-text class="size-5"/><a href="{{ route('submissions.files.download', $lpjFile) }}">{{ $lpjFile->original_name }}</a><span>v{{ $lpjFile->version }} · {{ $lpjFile->is_current ? 'Terkini' : 'Sebelumnya' }}</span></li>@endcan @endforeach</ul>
            @can('uploadRevision', $lpj)
                @foreach($linkedRevision?->revisionRequirements ?? [] as $revisionRequirement)<form method="POST" enctype="multipart/form-data" action="{{ route('submissions.files.store', $lpj) }}" class="plj-upload mt-4 space-y-3">@csrf<input type="hidden" name="service_requirement_id" value="{{ $revisionRequirement->service_requirement_id }}"><label for="linked-lpj-revision">Unggah perbaikan LPJ · {{ $revisionRequirement->serviceRequirement->name }}</label><input id="linked-lpj-revision" name="file" type="file" accept="application/pdf,.pdf" required/><button class="plj-button" type="submit">Kirim versi revisi LPJ</button></form>@endforeach
                @foreach($linkedApplicantComments as $lpjComment)<p class="plj-feedback">{{ $lpjComment->body }}</p>@endforeach
            @endcan
            @if($lpj->status === 'COMPLETED')<p class="plj-feedback">LPJ diterima. Dokumen Proposal dan LPJ tetap terhubung dengan riwayat persetujuan dan versi privatnya.</p>@endif
            </div>
        @endcan
    @endif
</section>

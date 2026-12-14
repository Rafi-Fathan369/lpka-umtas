<div class="dashboard-page document-review {{ ($embedded ?? false) ? 'document-review-embedded' : '' }}" data-pdf-review data-source="{{ route('submissions.document-review.source', [$submission, $file, 'salinan' => $baseEndorsement?->id]) }}" data-comment-next="{{ $nextCommentNumber }}" data-editable="{{ $canReview || ($canEndorse && isset($signingAssets['signature'])) ? 'true' : 'false' }}">
    <header class="document-review-heading"><div>@if($embedded ?? false)<h2 class="text-lg font-semibold">{{ $file->document_category }} · Pemeriksaan PDF</h2>@else<a class="av3-link" href="{{ route('submissions.show', $submission) }}#submission-pdf">Kembali ke pengajuan</a><x-dashboard-heading>{{ $submission->title }}</x-dashboard-heading>@endif<p>{{ $file->original_name }} · Versi {{ $file->version }} · {{ $file->is_current ? 'Terkini' : 'Versi sebelumnya' }}</p>@if($baseEndorsement)<p class="av3-muted">Menampilkan salinan dengan tanda tangan yang sudah tersimpan.</p>@endif</div><a class="av3-link" href="{{ route('submissions.files.download', $file) }}">Unduh PDF asli</a></header>
    @unless($embedded ?? false) @include('service-master.feedback') @endunless
    <div class="document-review-layout">
        <section class="document-reader" aria-label="PDF dan koreksi">
            <div class="document-toolbar" role="toolbar" aria-label="Alat pemeriksaan PDF">
                <button type="button" data-pdf-prev aria-label="Halaman sebelumnya">←</button><label>Halaman <input data-pdf-page type="number" min="1" value="1" aria-label="Nomor halaman"></label><span data-pdf-total></span><button type="button" data-pdf-next aria-label="Halaman berikutnya">→</button>
                <button type="button" data-pdf-zoom-out aria-label="Perkecil">−</button><output data-pdf-zoom>100%</output><button type="button" data-pdf-zoom-in aria-label="Perbesar">+</button>
                @if($canReview)
                    @foreach(['pan'=>'Baca', 'highlight'=>'Sorot kuning', 'red'=>'Tanda merah', 'pen'=>'Pena', 'comment'=>'Komentar', 'erase'=>'Hapus tanda'] as $tool=>$label)<button type="button" data-pdf-tool="{{ $tool }}" aria-pressed="{{ $tool === 'pan' ? 'true' : 'false' }}">{{ $label }}</button>@endforeach
                @elseif($canEndorse && isset($signingAssets['signature']))
                    @foreach(['pan'=>'Baca', 'signature'=>'Posisi tanda tangan', 'stamp'=>'Posisi stempel', 'erase'=>'Hapus posisi'] as $tool=>$label)@if($tool !== 'stamp' || isset($signingAssets['stamp']))<button type="button" data-pdf-tool="{{ $tool }}" aria-pressed="{{ $tool === 'pan' ? 'true' : 'false' }}">{{ $label }}</button>@endif @endforeach
                @endif
            </div>
            <p data-pdf-status class="document-reader-status" role="status">Memuat PDF…</p>
            <div class="v5-pdf-scroll"><div class="v5-pdf-sheet"><canvas data-pdf-canvas aria-label="Isi halaman PDF"></canvas><svg data-pdf-overlay viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-label="Koreksi pada halaman PDF"></svg></div></div>
            <p class="av3-muted">{{ $canEndorse ? 'Pilih alat posisi, lalu seret kotak pada halaman. Gambar dari pengaturan mengikuti proporsi aslinya.' : ($canReview ? 'Pilih alat lalu seret pada PDF. Komentar bisa diletakkan pada bagian yang perlu diperbaiki.' : 'Baca koreksi pada versi dokumen ini. Tindakan hanya tersedia saat giliran Anda.') }}</p>
        </section>
        <aside class="document-review-sidebar">
            @if($canReview)
                @php($hasNextStep = $submission->serviceType->workflowSteps()->where('step_order', '>', $submission->currentWorkflowStep->step_order)->exists())
                <form method="POST" action="{{ route('submissions.document-review.store', [$submission, $file]) }}" data-pdf-review-form>
                    @csrf
                    <input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_epoch" value="{{ $submission->getAttribute('review_epoch') }}"><input type="hidden" name="expected_sha256" value="{{ $digest }}"><input type="hidden" name="visibility" value="APPLICANT"><input type="hidden" name="annotation_payload" data-pdf-payload value="{{ old('annotation_payload', '[]') }}">
                    <h2>Keputusan pemeriksaan</h2>
                    <label for="document-decision">Tindakan</label><select name="operation" id="document-decision"><option value="approved" @selected(old('operation', 'approved') === 'approved')>{{ $hasNextStep ? 'Setujui dan teruskan' : 'Setujui / ACC akhir' }}</option><option value="revision_requested" @selected(old('operation') === 'revision_requested')>Minta revisi dokumen ini</option><option value="rejected" @selected(old('operation') === 'rejected')>Tolak pengajuan</option></select>
                    <label for="document-message">Catatan singkat</label><textarea id="document-message" name="applicant_message" rows="2" maxlength="2000" placeholder="Opsional untuk ACC. Revisi dapat memakai tanda pada PDF.">{{ old('applicant_message') }}</textarea>
                    <p data-pdf-submit-status role="status" tabindex="-1" hidden></p>
                    <button type="submit" class="av3-button" data-pdf-save disabled>Simpan keputusan</button>
                </form>
                <section data-pdf-comment-editor hidden aria-label="Komentar pada PDF">
                    <h2 data-pdf-comment-heading>Komentar pada PDF</h2>
                    <label for="document-position-comment">Apa yang perlu diperbaiki?</label><textarea id="document-position-comment" data-pdf-comment rows="3" maxlength="2000" placeholder="Contoh: Perbaiki jumlah anggaran ini."></textarea>
                    <div class="document-comment-actions"><button type="button" class="av3-button" data-pdf-comment-save>Simpan komentar</button><button type="button" class="av3-link" data-pdf-comment-cancel>Batal</button></div>
                </section>
                <button type="button" class="av3-link" data-pdf-undo>Batalkan tanda terakhir</button>
            @endif
            @if($canEndorse) @include('submissions.document-endorsement-form') @endif
            <section><h2>Koreksi pada halaman ini</h2><div data-pdf-comments aria-live="polite"></div></section>
            @foreach($reviews as $review)
                <details><summary>{{ $review->reviewer?->name ?? 'Pemeriksa' }} · {{ $review->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</summary><p class="whitespace-pre-wrap">{{ $review->applicant_message }}</p>@if($internal && $review->getAttribute('admin_instruction'))<p class="whitespace-pre-wrap">Internal: {{ $review->getAttribute('admin_instruction') }}</p>@endif</details>
            @endforeach
            {{ $reviews->links() }}
        </aside>
    </div>
    <script type="application/json" data-pdf-annotations>@json($annotations)</script>
</div>

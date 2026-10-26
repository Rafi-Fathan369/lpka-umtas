<x-layouts::app title="Detail Pengajuan">
    <div class="dashboard-page av3-page mx-auto {{ $pdfReview ? 'max-w-7xl' : 'max-w-5xl' }} space-y-6">
        <header>@can('viewAny', \App\Models\Submission::class)<a href="{{ route('student-services.index', ['tab' => 'applications']) }}" class="text-sm underline">Pengajuan saya</a>@endcan<x-dashboard-heading class="mt-3">{{ $submission->title }}</x-dashboard-heading><p class="mt-2 text-sm">{{ $submission->serviceType->name }} · {{ $submission->tracking_code }}</p><p class="mt-2 text-sm font-semibold"><x-submission-status :status="$submission->status" /></p></header>
        @include('service-master.feedback')
        @if($whatsAppUrl)
            <div class="submission-wa"><a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer"><x-sidebar-icon name="comment"/>{{ auth()->user()->hasRole('mahasiswa') ? 'Konfirmasi Unggahan via WhatsApp' : 'Kabari Admin via WhatsApp' }}</a><span class="av3-muted">Pesan dikirim manual melalui WhatsApp.</span></div>
        @elseif(!$submission->confidential())
            <p class="av3-muted">Tombol WhatsApp tersedia setelah unggahan atau tindakan tercatat dan kontak Admin aktif diatur.</p>
        @endif
        <section class="v4-submission-context" aria-label="Informasi pengajuan"><dl><div><dt>Pemohon</dt><dd>{{ $submission->submitter_label ?: ($submission->user?->name ?: $submission->guest_name) ?: 'Belum tercatat' }}</dd></div><div><dt>Bagian tujuan</dt><dd>{{ $submission->division?->name ?? 'LPKA / tingkat lembaga' }}</dd></div><div><dt>Pemeriksa saat ini</dt><dd>{{ $submission->currentWorkflowStep?->name ?? 'Tidak ada tahap aktif' }}@if($submission->currentWorkflowStep)<p class="av3-muted">{{ str_replace('_', ' ', ucfirst($submission->currentWorkflowStep->role_key)) }} · Penanggung jawab sesuai role, bukan penugasan individu.</p>@endif</dd></div><div><dt>Dokumen pengajuan</dt><dd>{{ $submission->files->where('is_current', true)->count() }} versi terkini · {{ $submission->files->count() }} versi tersimpan <a class="av3-link" href="#submission-documents">Periksa dokumen</a></dd></div></dl></section>
        <p class="whitespace-pre-wrap text-sm">{{ $submission->description }}</p>
        @if($submission->letter_type)<p class="text-sm"><strong>Jenis surat:</strong> {{ $submission->letter_type->label() }}</p>@endif
        @if ($submission->form_profile !== \App\Enums\ServiceFormProfile::STANDARD)
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                @if ($submission->activity_date)<div><dt class="font-medium">Tanggal kegiatan</dt><dd>{{ $submission->activity_date->format('d/m/Y') }}</dd></div>@endif
                <div><dt class="font-medium">Pengaju</dt><dd>{{ $submission->submitter_label }}</dd></div>
                <div><dt class="font-medium">ORMAWA</dt><dd>{{ $submission->ormawa?->name ?? 'Tidak terkait ORMAWA' }}</dd></div>
            </dl>
        @endif
        @can('update', $submission)
            <form method="POST" action="{{ route('submissions.metadata', $submission) }}" class="space-y-4 border-y border-zinc-200 py-5 dark:border-zinc-700">
                @csrf @method('PUT')
                <h2 class="text-lg font-semibold">Data draf</h2>
                <flux:input name="title" label="Judul pengajuan" :value="old('title', $submission->title)" required maxlength="255" />
                @include('submissions.letter-type-field', ['requiresLetterType' => $submission->requires_letter_type, 'selectedLetterType' => $submission->letter_type?->value])
                <flux:textarea name="description" label="Deskripsi" rows="3" maxlength="10000">{{ old('description', $submission->description) }}</flux:textarea>
                @include('submissions.profile-fields', ['profile' => $submission->form_profile])
                <flux:button type="submit">Simpan data draf</flux:button>
            </form>
        @endcan
        @include('submissions.outputs')
        @if ($submission->confidential())<p class="border-l-2 border-zinc-500 pl-3 text-sm">Pengajuan rahasia. Akses dibatasi berdasarkan pemohon dan bagian penanggung jawab.</p>@endif
        @if ($submission->currentWorkflowStep)<p class="text-sm">Tahap saat ini: {{ $submission->currentWorkflowStep->name }}</p>@endif
        @if($pdfFiles->isNotEmpty())
            <section id="submission-pdf" aria-label="Dokumen dan pemeriksaan PDF">
                @if($pdfFiles->count() > 1)
                    <nav class="document-file-switcher" aria-label="Pilih dokumen PDF">@foreach($pdfFiles as $document)<a href="{{ route('submissions.show', [$submission, 'document_file' => $document->id]) }}#submission-pdf" @if($document->id === ($pdfReview['file']->id ?? request()->integer('document_file', $pdfFiles->first()->id))) aria-current="true" @endif>{{ $document->document_category }}</a>@endforeach</nav>
                @endif
                @if($pdfReview) @include('submissions.document-review-content', $pdfReview + ['embedded' => true]) @else <p class="av3-panel" role="status">PDF belum dapat ditampilkan. Hubungi Admin untuk memeriksa berkas tersimpan sebelum mengambil keputusan.</p> @endif
            </section>
        @else
        @can('actOnCurrentStep', $submission)
            <section id="submission-actions" class="av3-panel space-y-4"><h2 class="text-lg font-semibold">Tindakan tahap ini</h2><p class="av3-muted">Periksa dokumen dan riwayat sebelum mengambil keputusan. Catatan atau alasan wajib untuk revisi dan penolakan.</p>
                @if (auth()->user()->hasRole('super_admin') && $submission->currentWorkflowStep->role_key === 'super_admin')
                    <form method="POST" action="{{ route('workflow.verify', $submission) }}" class="flex flex-wrap items-end gap-3" data-confirm-message="Verifikasi dan teruskan pengajuan ini ke tahap berikutnya?" onsubmit="return confirm('Verifikasi dan teruskan pengajuan ini ke tahap berikutnya?')">@csrf<flux:input name="notes" label="Catatan internal (opsional)" maxlength="10000"/><flux:button type="submit" variant="primary">Verifikasi dan teruskan</flux:button></form>
                    <p class="text-sm">Untuk meminta revisi atau menolak pengajuan, gunakan formulir keputusan di bawah.</p>
                @endif
                <form method="POST" action="{{ route('workflow.decide', $submission) }}" class="space-y-4" data-confirm-message="Simpan keputusan untuk pengajuan ini? Periksa keputusan dan catatan sebelum melanjutkan." onsubmit="return confirm('Simpan keputusan untuk pengajuan ini? Periksa keputusan dan catatan sebelum melanjutkan.')">@csrf
                        <flux:textarea name="notes" label="Catatan atau alasan" rows="3" maxlength="10000">{{ old('notes') }}</flux:textarea>
                        <fieldset class="space-y-2"><legend class="text-sm font-medium">Dokumen yang perlu diperbaiki jika meminta revisi</legend>@forelse ($submission->serviceType->requirements as $requirement)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="revision_requirements[]" value="{{ $requirement->id }}" class="size-4">{{ $requirement->name }}</label>@empty<p class="text-sm">Layanan ini tidak memiliki persyaratan dokumen untuk revisi.</p>@endforelse</fieldset>
                        <div class="av3-actions">@if (!(auth()->user()->hasRole('super_admin') && $submission->currentWorkflowStep->role_key === 'super_admin' && $submission->status === 'SUBMITTED'))<button class="av3-button" type="submit" name="decision" value="approved">Setujui tahap</button>@endif<button class="av3-button v4-button-warning" type="submit" name="decision" value="revision_requested">Minta revisi</button><button class="av3-button v4-button-danger" type="submit" name="decision" value="rejected">Tolak pengajuan</button></div>
                    </form>
            </section>
        @endcan
        @endif
        @can('viewAny', [\App\Models\SubmissionApproval::class, $submission])
            @if(!$submission->isLetter())
                <section class="av3-panel" aria-labelledby="submission-workflow-visual"><h2 id="submission-workflow-visual">Alur dan keputusan tercatat</h2><p class="av3-muted">Klik tahap untuk melihat penanggung jawab. Keputusan terakhir bukan pengganti status atau tahap pengajuan saat ini.</p><x-admin-workflow :steps="$submission->serviceType->workflowSteps" :division-name="$submission->division?->name" :submission="$submission" :decisions="$approvals" /></section>
            @endif
            <details class="submission-optional"><summary>Keputusan pemeriksaan terdahulu</summary><ol class="divide-y divide-zinc-200 text-sm dark:divide-zinc-700">@forelse ($approvals as $approval)<li class="py-3"><p class="font-medium">{{ $approval->workflowStep->name }} · {{ ['approved' => 'Disetujui', 'revision_requested' => 'Revisi diminta', 'rejected' => 'Ditolak'][$approval->decision] }}</p><p class="mt-1 text-xs">{{ $approval->approver?->name ?? 'Akun dinonaktifkan' }} · {{ $approval->decided_at->format('d/m/Y H:i') }}</p>@if ($approval->notes)<p class="mt-2 whitespace-pre-wrap">{{ $approval->notes }}</p>@endif</li>@empty<li class="py-3">Belum ada keputusan.</li>@endforelse</ol></details>
        @endcan
        @if($endorsements->isNotEmpty())<section class="av3-panel"><h2>Salinan bertanda tangan</h2>@foreach($endorsements as $endorsement)<p><a class="av3-link" href="{{ route('submissions.endorsed.download', $endorsement) }}">Unduh salinan · {{ $endorsement->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</a> · {{ $endorsement->signer?->name ?? 'Pemeriksa' }} </p>@endforeach</section>@endif
        <section id="submission-documents" class="space-y-4 border-t border-zinc-200 pt-5 dark:border-zinc-700"><h2 class="text-lg font-semibold">Dokumen dan versi</h2>
            <div class="min-w-0"><x-dashboard-table label="Dokumen dan versi pengajuan"><table class="w-full text-left text-sm"><thead><tr class="border-b border-zinc-300 dark:border-zinc-600"><th scope="col" class="py-2">Dokumen</th><th scope="col" class="px-3">Versi</th><th scope="col" class="px-3">Status versi</th><th scope="col" class="px-3">Berkas</th></tr></thead><tbody>@forelse ($submission->files as $file)<tr class="border-b border-zinc-200 dark:border-zinc-700"><td class="py-3">{{ $file->document_category }}</td><td class="px-3">{{ $file->version }}</td><td class="px-3">{{ $file->is_current ? 'Terkini' : 'Sebelumnya' }}</td><td class="px-3"><a href="{{ route('submissions.files.download', $file) }}" class="underline">{{ $file->original_name }}</a>@if($file->mime_type === 'application/pdf')<a href="{{ route('submissions.document-review', [$submission, $file]) }}" class="av3-link block mt-2">Periksa PDF / Lihat koreksi</a>@endif</td></tr>@empty<tr><td colspan="4" class="py-3">Belum ada dokumen.</td></tr>@endforelse</tbody></table></x-dashboard-table></div>
            @can('update', $submission)
                @foreach ($submission->serviceType->requirements as $requirement)
                    <form method="POST" enctype="multipart/form-data" action="{{ route('submissions.files.store', $submission) }}" class="space-y-2 border-b border-zinc-200 py-3 dark:border-zinc-700">@csrf<input type="hidden" name="service_requirement_id" value="{{ $requirement->id }}"><label for="replace-{{ $requirement->id }}" class="block text-sm font-medium">{{ $requirement->name }} ({{ $requirement->is_required ? 'wajib' : 'opsional' }})</label><p class="text-xs">{{ implode(', ', $requirement->allowed_extensions) }}; maksimal {{ $requirement->max_size_mb }} MB. Versi sebelumnya tetap tersimpan.</p><input id="replace-{{ $requirement->id }}" type="file" name="file" required class="block w-full text-sm"><flux:button type="submit" size="sm">Simpan versi dokumen</flux:button></form>
                @endforeach
                <form method="POST" action="{{ route('submissions.submit', $submission) }}" data-confirm-message="Kirim pengajuan beserta dokumen terkini untuk diproses?" onsubmit="return confirm('Kirim pengajuan beserta dokumen terkini untuk diproses?')">@csrf<flux:button type="submit" variant="primary">Kirim pengajuan</flux:button></form>
            @else <p class="text-sm">Dokumen pengajuan yang telah dikirim tidak dapat diganti pada tahap ini.</p> @endcan
            @can('uploadRevision', $submission)
                <div class="space-y-4 border-t border-zinc-200 pt-5 dark:border-zinc-700"><h3 class="font-semibold">Unggah dokumen revisi</h3><p class="text-sm">Unggah semua dokumen yang diminta. Versi sebelumnya tetap tersimpan.</p>
                    @foreach ($revisionApproval?->revisionRequirements ?? [] as $revisionRequirement)
                        <form method="POST" enctype="multipart/form-data" action="{{ route('submissions.files.store', $submission) }}" class="space-y-2 border-b border-zinc-200 py-3 dark:border-zinc-700">@csrf<input type="hidden" name="service_requirement_id" value="{{ $revisionRequirement->service_requirement_id }}"><label for="revision-file-{{ $revisionRequirement->service_requirement_id }}" class="block text-sm font-medium">{{ $revisionRequirement->serviceRequirement->name }}</label><input id="revision-file-{{ $revisionRequirement->service_requirement_id }}" type="file" name="file" required class="block w-full text-sm"><flux:button type="submit" size="sm">Kirim versi revisi</flux:button>@if ($revisionRequirement->submission_file_id)<p class="text-xs">Dokumen ini sudah dikirim untuk revisi.</p>@endif</form>
                    @endforeach
                </div>
            @endcan
        </section>
        <details class="submission-optional"><summary>Catatan tambahan (opsional)</summary>@forelse ($comments as $comment)<div class="border-b border-zinc-200 py-3 dark:border-zinc-700"><p class="text-xs">{{ $comment->created_at->format('d/m/Y H:i') }}{{ $comment->visibility === 'INTERNAL' ? ' · Internal' : '' }}</p><p class="mt-2 whitespace-pre-wrap text-sm">{{ $comment->body }}</p></div>@empty<p class="text-sm">Belum ada catatan untuk ditampilkan.</p>@endforelse
            <form method="POST" action="{{ route('submissions.comments.store', $submission) }}" class="space-y-3">@csrf<flux:textarea name="body" label="Tambah catatan" required maxlength="10000">{{ old('body') }}</flux:textarea>@can('internal', [\App\Models\SubmissionComment::class, $submission])<flux:select name="visibility" label="Visibilitas"><option value="APPLICANT">Dapat dilihat pemohon</option><option value="INTERNAL">Internal</option></flux:select>@else<input type="hidden" name="visibility" value="APPLICANT">@endcan<flux:button type="submit">Simpan catatan</flux:button></form>
        </details>
        <details class="submission-optional"><summary>Riwayat pengajuan</summary>@include('submissions.timeline')<a href="{{ route('submissions.history', $submission) }}" class="text-sm underline">Lihat halaman riwayat</a></details>
    </div>
@include('ai.documents')
</x-layouts::app>

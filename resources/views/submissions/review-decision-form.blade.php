@php
    $reviewValues = $draft?->getAttribute('payload') ?? [];
    $operation = old('operation', $reviewValues['operation'] ?? 'note');
    $revisionRequirements = (array) old('revision_requirements', $reviewValues['revision_requirements'] ?? [$file->service_requirement_id]);
@endphp
<section class="v5-section v5-decision-section"><p class="v5-kicker">{{ $submission->tracking_code }}</p><h2>Keputusan & instruksi</h2><p>{{ $submission->user?->name }} · {{ $submission->currentWorkflowStep?->name }}</p>
<form class="v5-form" method="POST" action="{{ route('submissions.reviews.store',[$submission,$file]) }}" data-pdf-review-form data-draft-url="{{ route('submissions.reviews.draft',[$submission,$file]) }}">
    @csrf
    <input type="hidden" name="request_key" value="{{ old('request_key', (string)\Illuminate\Support\Str::uuid()) }}">
    <input type="hidden" name="expected_epoch" value="{{ $submission->getAttribute('review_epoch') }}">
    <input type="hidden" name="expected_sha256" value="{{ $digest }}">
    <input type="hidden" name="draft_revision" value="{{ old('draft_revision', $draft?->getAttribute('revision') ?? 0) }}">
    <input type="hidden" name="annotation_payload" value="{{ old('annotation_payload', json_encode($reviewValues['annotations'] ?? [])) }}" data-pdf-payload>
    <fieldset class="v5-decision-options"><legend>Pilih keputusan</legend>
        @foreach(['approved'=>['Setujui / ACC','check'],'revision_requested'=>['Minta Revisi','pen'],'return_admin'=>['Kembalikan ke Admin','undo']] as $value=>$choice)
        <label class="v5-decision-choice" data-tone="{{ $value }}"><input type="radio" name="operation" value="{{ $value }}" @checked($operation===$value) required><x-sidebar-icon :name="$choice[1]"/><span>{{ $choice[0] }}</span></label>
        @endforeach
    </fieldset>
    <details class="v5-extra-decisions" @if(in_array($operation,['meeting','hardcopy','rejected','note'])) open @endif><summary>Tindakan lainnya</summary><fieldset class="v5-decision-options"><legend class="sr-only">Tindakan tambahan</legend>@foreach(['meeting'=>'Minta Pertemuan','hardcopy'=>'Minta Hardcopy','rejected'=>'Tolak','note'=>'Beri Catatan'] as $value=>$label)<label class="v5-decision-choice"><input type="radio" name="operation" value="{{ $value }}" @checked($operation===$value)><span>{{ $label }}</span></label>@endforeach</fieldset></details>
    <div data-review-field="approved note"><flux:select name="visibility" label="Koreksi pada dokumen"><option value="APPLICANT" @selected(old('visibility',$reviewValues['visibility']??'APPLICANT')==='APPLICANT')>Dapat dibaca mahasiswa</option><option value="INTERNAL" @selected(old('visibility',$reviewValues['visibility']??'APPLICANT')==='INTERNAL')>Internal Kepala LPKA & Admin</option></flux:select></div>
    <div data-review-field="approved revision_requested note meeting hardcopy rejected"><label class="v5-block-label" for="review-applicant-message"><span data-review-message-label>Catatan kepada mahasiswa</span><textarea id="review-applicant-message" name="applicant_message" rows="3" maxlength="10000">{{ old('applicant_message',$reviewValues['applicant_message']??'') }}</textarea></label></div>
    <fieldset data-review-field="revision_requested"><legend>Dokumen yang perlu diperbaiki</legend>@foreach($submission->serviceType->requirements as $requirement)<label><input type="checkbox" name="revision_requirements[]" value="{{ $requirement->id }}" @checked(in_array($requirement->id,$revisionRequirements))>{{ $requirement->name }}</label>@endforeach</fieldset>
    <div data-review-field="meeting" class="v5-field-grid"><flux:input name="meeting_at" type="datetime-local" label="Waktu pertemuan (WIB, opsional)" :value="old('meeting_at',$reviewValues['meeting_at']??null)"/><flux:input name="meeting_place" label="Tempat (opsional)" :value="old('meeting_place',$reviewValues['meeting_place']??null)" maxlength="255"/></div>
    <div data-review-field="hardcopy"><flux:input name="hardcopy_document" label="Dokumen yang harus diserahkan" :value="old('hardcopy_document',$reviewValues['hardcopy_document']??null)" maxlength="255"/><flux:input name="hardcopy_copies" type="number" min="1" max="50" label="Jumlah rangkap (opsional)" :value="old('hardcopy_copies',$reviewValues['hardcopy_copies']??null)"/></div>
    <label class="v5-block-label" for="review-admin-instruction"><span data-review-instruction-label>Instruksi untuk Super Admin (internal, opsional)</span><textarea id="review-admin-instruction" name="admin_instruction" rows="3" maxlength="10000" placeholder="Contoh: tolong koordinasikan perbaikan dengan mahasiswa.">{{ old('admin_instruction',$reviewValues['admin_instruction']??'') }}</textarea></label>
    <p class="av3-muted" data-review-outcome>Draft belum mengirim keputusan atau tugas Admin.</p>
    <div class="v5-review-submit"><button class="av3-button av3-button-soft" type="button" data-pdf-draft>Simpan Draft Review</button><button class="av3-button" type="submit" data-pdf-save disabled>Kirim Keputusan</button></div>
    <p data-pdf-submit-status role="status" aria-live="polite">@if($draft)Draft pribadi dipulihkan. Keputusan belum dikirim.@endif</p>
</form>
<dialog class="v5-confirm-dialog" data-pdf-confirm aria-labelledby="pdf-confirm-title" aria-describedby="pdf-confirm-description"><div class="v5-confirm-symbol"><x-sidebar-icon name="check"/></div><h2 id="pdf-confirm-title" data-pdf-confirm-title></h2><p id="pdf-confirm-description" data-pdf-confirm-description></p><div class="av3-actions"><button type="button" class="av3-button av3-button-soft" data-pdf-confirm-cancel>Batal</button><button type="button" class="av3-button" data-pdf-confirm-accept></button></div></dialog>
</section>

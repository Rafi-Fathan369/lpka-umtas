@php($draftSubmission = $draftSubmission ?? null)
<div class="v5-field-grid">
    <flux:input name="activity_date" type="date" label="Tanggal mulai rencana" :value="old('activity_date', $draftSubmission?->activity_date?->format('Y-m-d'))" data-proposal-required/>
    <flux:input name="planned_end_date" type="date" label="Tanggal selesai rencana" :value="old('planned_end_date', $draftSubmission?->getAttribute('planned_end_date'))" data-proposal-required/>
</div>
<flux:input name="activity_location" label="Lokasi kegiatan" :value="old('activity_location', $draftSubmission?->getAttribute('activity_location'))" maxlength="255" data-proposal-required/>

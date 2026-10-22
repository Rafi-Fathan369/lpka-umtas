@can('update', $submission)
<form method="POST" action="{{ route('submissions.metadata', $submission) }}" class="v5-form">
    @csrf @method('PUT')
    <flux:input name="title" label="Nama kegiatan" :value="old('title', $submission->title)" required maxlength="255"/>
    @include('submissions.proposal-activity-fields', ['draftSubmission'=>$submission])
    @include('submissions.proposal-category-fields', ['draftSubmission'=>$submission])
    <flux:textarea name="description" label="Informasi kegiatan" maxlength="10000">{{ old('description', $submission->description) }}</flux:textarea>
    <button class="av3-button" type="submit">Simpan data draf</button>
</form>
@endcan

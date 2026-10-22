@php($draftSubmission = $draftSubmission ?? null)
<div data-proposal-category>
    <fieldset class="v5-category-options"><legend class="sr-only">Kategori pengusul</legend>
        @foreach(\App\Services\Submissions\ProposalApplicant::CATEGORIES as $value=>$label)
        <label><input type="radio" name="proposer_category" value="{{ $value }}" @checked(old('proposer_category', $draftSubmission?->getAttribute('proposer_category') ?? 'INDIVIDUAL') === $value)><span>{{ $label }}</span></label>
        @endforeach
    </fieldset>
    <div data-proposal-organization class="v5-field-grid">
        <flux:select name="ormawa_id" label="Organisasi terdaftar"><option value="">Isi nama organisasi sendiri</option>@foreach($ormawas as $ormawa)<option value="{{ $ormawa->id }}" data-category="{{ $ormawa->category?->value }}" @selected(old('ormawa_id',$draftSubmission?->ormawa_id)==$ormawa->id)>{{ $ormawa->name }}</option>@endforeach</flux:select>
        <flux:input name="proposer_name" label="Nama organisasi (jika tidak terdaftar)" :value="old('proposer_name', $draftSubmission?->getAttribute('proposer_name'))" maxlength="255"/>
    </div>
</div>

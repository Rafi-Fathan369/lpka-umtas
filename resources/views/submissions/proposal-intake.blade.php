@php
    $applicant = auth()->user();
    $missing = app(\App\Services\Submissions\ProposalApplicant::class)->missing($applicant);
    if($service->requires_complete_profile) $missing = array_values(array_unique(array_merge($missing, app(\App\Services\Users\AccountProfile::class)->missing($applicant))));
@endphp
<div class="v5-submission v5-intake" data-proposal-intake data-profile-ready="{{ $missing === [] ? 'true':'false' }}">
    <header class="v5-intake-heading"><div><p class="v5-kicker">PENGAJUAN KEGIATAN</p><h2>{{ $service->name }}</h2><p>{{ $service->description }}</p></div><x-management-illustration kind="documents"/></header>
    <ol class="v5-intake-steps" aria-label="Langkah pengajuan">@foreach(['Identitas','Kegiatan','Pengusul','Dokumen','Kirim'] as $label)<li><span>{{ $loop->iteration }}</span>{{ $label }}</li>@endforeach</ol>
    <div class="v5-form-progress"><span data-proposal-progress-label>Kelengkapan formulir</span><progress data-proposal-progress max="100" value="0" aria-label="Kelengkapan formulir"></progress></div>
    <form method="POST" enctype="multipart/form-data" action="{{ route('submissions.store') }}" data-proposal-form>
        @csrf<input type="hidden" name="service_type_id" value="{{ $service->id }}">
        <section class="v5-intake-section"><div class="v5-step-number"><x-sidebar-icon name="users"/></div><div><h3>1. Identitas Pemohon</h3><dl class="v5-identity-grid">@foreach(['name'=>'Nama lengkap','nim'=>'NIM','study_program'=>'Program Studi','email'=>'Email','phone'=>'Nomor WhatsApp'] as $field=>$label)<div><dt>{{ $label }}</dt><dd>{{ $applicant->getAttribute($field) ?: 'Belum diisi' }}</dd></div>@endforeach</dl>
            @if($missing !== [])<aside class="v5-profile-alert" role="status"><strong>Lengkapi profil sebelum mengirim</strong><p>Masih perlu dilengkapi: {{ implode(', ', $missing) }}.</p><a class="av3-button" href="{{ route('profile.edit') }}">Lengkapi Profil</a><p>Anda tetap dapat menyimpan draf.</p></aside>@else<a class="av3-link" href="{{ route('profile.edit') }}">Perbarui profil</a>@endif
        </div></section>
        <section class="v5-intake-section"><div class="v5-step-number"><x-sidebar-icon name="calendar"/></div><div class="v5-form"><h3>2. Informasi Kegiatan</h3><flux:input name="title" label="Nama kegiatan" :value="old('title')" maxlength="255" required data-proposal-required/>
            @include('submissions.proposal-activity-fields')<flux:textarea name="description" label="Ringkasan kegiatan" maxlength="10000" rows="3">{{ old('description') }}</flux:textarea>
        </div></section>
        <section class="v5-intake-section"><div class="v5-step-number"><x-sidebar-icon name="organization"/></div><div><h3>3. Kategori Pengusul</h3>@include('submissions.proposal-category-fields')</div></section>
        <section class="v5-intake-section"><div class="v5-step-number"><x-sidebar-icon name="files"/></div><div><h3>4. Unggah Dokumen</h3>
            @forelse($service->requirements as $requirement)<label class="v5-upload-field" for="proposal-document-{{ $requirement->id }}"><span><strong>{{ $requirement->name }}</strong><small>{{ $requirement->is_required ? 'Wajib sebelum kirim':'Opsional' }} · {{ implode(', ', $requirement->allowed_extensions) }} · maks. {{ $requirement->max_size_mb }} MB</small></span><p>{{ $requirement->description }}</p><input id="proposal-document-{{ $requirement->id }}" name="files[{{ $requirement->id }}]" type="file" accept="{{ implode(',', array_map(fn($extension)=>'.'.$extension,$requirement->allowed_extensions)) }}" @if($requirement->is_required) data-proposal-required @endif></label>@empty<p>Tidak ada persyaratan dokumen.</p>@endforelse
        </div></section>
        <section class="v5-intake-section"><div class="v5-step-number"><x-sidebar-icon name="send"/></div><div><h3>5. Kirim Proposal</h3><p>Dokumen disimpan privat. Setelah dikirim, kelengkapan diperiksa oleh Super Admin.</p><div class="av3-actions"><button class="av3-button av3-button-soft" type="submit" name="intent" value="draft">Simpan draf</button><button class="av3-button" type="submit" name="intent" value="submit" @disabled($missing !== [])>Kirim Proposal</button></div></div></section>
    </form>
</div>

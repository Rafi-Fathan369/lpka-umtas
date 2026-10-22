<div class="submission-intake space-y-6">
@include('service-master.feedback')
<form method="GET" action="{{ route($guest ? 'guest-submissions.create' : 'submissions.create') }}" class="flex flex-wrap items-end gap-3 border-b border-zinc-200 pb-6 dark:border-zinc-700">
    <div class="min-w-0 flex-1"><flux:select name="service_type_id" label="Jenis layanan" required><option value="">Pilih layanan</option>@foreach ($services as $option)<option value="{{ $option->id }}" @selected($service?->id === $option->id)>{{ $option->name }}</option>@endforeach</flux:select></div>
    <flux:button type="submit">Tampilkan formulir</flux:button>
</form>
@if ($service)
    @if(!$guest && $service->getAttribute('proposal_v5_enabled'))
        @include('submissions.proposal-intake')
    @else
    <div><h2 class="text-lg font-semibold">{{ $service->name }}</h2><p class="mt-2 text-sm">{{ $service->description }}</p>@if ($service->is_confidential)<p class="mt-2 text-sm font-medium">Layanan rahasia. Informasi pengajuan dibatasi untuk pemohon dan Kepala Bagian yang bertanggung jawab.</p>@endif</div>
    <form method="POST" enctype="multipart/form-data" action="{{ route($guest ? 'guest-submissions.store' : 'submissions.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="service_type_id" value="{{ $service->id }}">
        @if ($guest)
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['name' => 'Nama lengkap', 'nim' => 'NIM', 'study_program' => 'Program studi', 'faculty' => 'Fakultas', 'email' => 'Email', 'phone' => 'Nomor WhatsApp'] as $field => $label)
                    <flux:input name="guest_{{ $field }}" :label="$label.' (wajib)'" :type="$field === 'email' ? 'email' : 'text'" :value="old('guest_'.$field)" required maxlength="{{ $field === 'nim' ? 50 : ($field === 'phone' ? 30 : 255) }}" />
                @endforeach
            </div>
        @elseif(auth()->user()?->hasRole('mahasiswa'))
            <div class="profile-intake-identity"><strong>Identitas dari profil Anda</strong><p>{{ auth()->user()->name }} · {{ auth()->user()->nim ?: 'NIM belum diisi' }} · {{ auth()->user()->study_program ?: 'Prodi belum diisi' }}</p><p>{{ auth()->user()->email }} · {{ auth()->user()->phone ?: 'WhatsApp belum diisi' }}</p><a href="{{ route('profile.edit') }}">Perbarui profil</a></div>
        @endif
        <flux:input name="title" :label="$service->form_profile === \App\Enums\ServiceFormProfile::LPJ ? 'Nama kegiatan (wajib)' : 'Judul pengajuan (wajib)'" :value="old('title')" required maxlength="255" />
        @include('submissions.profile-fields', ['profile' => $service->form_profile])
        @if($service->getAttribute('proposal_v5_enabled'))<flux:input name="activity_date" type="date" label="Tanggal kegiatan" :value="old('activity_date')"/><flux:select name="ormawa_id" label="ORMAWA (opsional)"><option value="">Tidak terkait ORMAWA</option>@foreach($ormawas as $ormawa)<option value="{{ $ormawa->id }}" @selected(old('ormawa_id')==$ormawa->id)>{{ $ormawa->name }}</option>@endforeach</flux:select>@endif
        <flux:textarea name="description" label="Deskripsi" rows="4" maxlength="10000">{{ old('description') }}</flux:textarea>
        <section class="space-y-4 border-t border-zinc-200 pt-5 dark:border-zinc-700"><h3 class="font-semibold">Persyaratan dokumen</h3>
            @forelse ($service->requirements as $requirement)
                <div><label for="requirement-{{ $requirement->id }}" class="block text-sm font-medium">{{ $requirement->name }} — {{ $requirement->is_required ? 'Wajib sebelum dikirim' : 'Opsional' }}</label><p class="my-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $requirement->description }} {{ implode(', ', $requirement->allowed_extensions) }}; maksimal {{ $requirement->max_size_mb }} MB.</p><input id="requirement-{{ $requirement->id }}" type="file" name="files[{{ $requirement->id }}]" accept="{{ implode(',', array_map(fn ($extension) => '.'.$extension, $requirement->allowed_extensions)) }}" @required($guest && $requirement->is_required) class="block w-full rounded-md border border-zinc-300 p-2 text-sm dark:border-zinc-600"></div>
            @empty <p class="text-sm">Layanan ini tidak mensyaratkan dokumen.</p> @endforelse
        </section>
        <div class="flex flex-wrap gap-3">
            @if (! $guest)<flux:button type="submit" name="intent" value="draft">Simpan draf</flux:button>@endif
            @if ($guest)<flux:button type="submit" variant="primary">Kirim pengajuan</flux:button>@else<flux:button type="submit" name="intent" value="submit" variant="primary">Kirim pengajuan</flux:button>@endif
        </div>
        <p class="text-sm text-zinc-600 dark:text-zinc-300">Dokumen disimpan secara privat. Pengajuan yang sudah dikirim tidak dapat diubah pada tahap ini.</p>
    </form>
    @endif
@elseif ($services->isEmpty())
    <p class="text-sm">Belum ada layanan yang tersedia.</p>
@endif
</div>

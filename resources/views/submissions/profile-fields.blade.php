@if ($profile !== \App\Enums\ServiceFormProfile::STANDARD)
    <div class="grid gap-4 sm:grid-cols-2">
        @if ($profile === \App\Enums\ServiceFormProfile::LPJ)
            <flux:input type="date" name="activity_date" label="Tanggal kegiatan (wajib sebelum dikirim)" :value="old('activity_date', isset($submission) ? $submission->activity_date?->format('Y-m-d') : '')" />
            <flux:select name="submitter_type" label="Jenis pengaju">
                @foreach (\App\Enums\ActivitySubmitterType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('submitter_type', $submission->submitter_type ?? 'MAHASISWA') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input name="submitter_label" label="Nama organisasi / panitia / pengaju lain" :value="old('submitter_label', $submission->submitter_label ?? '')" maxlength="255" description="Untuk mahasiswa perorangan, nama diambil dari akun. Untuk jenis pengaju lain, isi nama sebelum mengirim." />
        @endif
        <flux:select name="ormawa_id" :label="$profile === \App\Enums\ServiceFormProfile::LPJ ? 'ORMAWA (opsional)' : 'ORMAWA (wajib sebelum dikirim)'">
            <option value="">Pilih jika terkait ORMAWA</option>
            @foreach ($ormawas as $ormawa)
                <option value="{{ $ormawa->id }}" @selected(old('ormawa_id', $submission->ormawa_id ?? auth()->user()?->ormawa_id ?? '') == $ormawa->id)>{{ $ormawa->name }}</option>
            @endforeach
        </flux:select>
    </div>
    @if ($profile === \App\Enums\ServiceFormProfile::LPJ)
        <p class="text-sm">Unggah satu PDF lengkap yang memuat laporan kegiatan, keuangan, foto, dan lampiran. Pengajuan perorangan atau panitia tidak memerlukan ORMAWA.</p>
    @else
        <p class="text-sm">Pilih ORMAWA aktif sebelum mengirim. Dokumen persyaratan di bawah adalah berkas pemohon; SK resmi dilampirkan petugas setelah pengajuan selesai.</p>
    @endif
@endif

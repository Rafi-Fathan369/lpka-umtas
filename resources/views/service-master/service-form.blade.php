<x-layouts::app :title="$service->exists ? 'Kelola Layanan' : 'Tambah Layanan'">
    <div class="dashboard-page av3-page v4-workspace mx-auto max-w-5xl space-y-8" data-service-workspace data-premium-tabs>
        <header>
            <a href="{{ route('services.index') }}" class="text-sm underline underline-offset-4">Manajemen Layanan</a>
            <x-dashboard-heading class="mt-3">{{ $service->exists ? $service->name : 'Tambah layanan' }}</x-dashboard-heading>
            <flux:text class="mt-2">Atur konfigurasi layanan. Nonaktifkan layanan untuk menghentikan ketersediaannya.</flux:text>
            @if($service->usesAchievementRegister())<p class="av3-notice mt-3">Katalog layanan ini membuka Prestasi Mandiri: data langsung tercatat dan diverifikasi PMB, tanpa approval Proposal/LPJ. URL eksternal lama dipertahankan sebagai referensi.</p><a class="text-sm underline" href="{{ route('achievements.index') }}">Buka Prestasi Mandiri</a>@endif
        </header>
        @include('service-master.feedback')
        @include('service-master.stepper')
        <form id="service-settings-form" method="POST" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" class="space-y-5">
            @csrf
            @if ($service->exists) @method('PUT') @endif
            <section id="service-step-1" data-premium-panel="information" class="av3-stage"><h2><span class="av3-step-number">1</span> Informasi Layanan</h2><div class="grid gap-5 md:grid-cols-2">
                <flux:input name="name" label="Nama layanan" :value="old('name', $service->name)" required maxlength="255" />

                <flux:input name="code" label="Kode layanan" :value="old('code', $service->code)" description="Huruf kapital, angka, tanda hubung, atau garis bawah." required maxlength="255" />
                <flux:input name="slug" label="Slug" :value="old('slug', $service->slug)" description="Huruf kecil dan angka, dipisahkan tanda hubung." required maxlength="255" />
            </div>
            <flux:textarea name="description" label="Deskripsi" rows="3">{{ old('description', $service->description) }}</flux:textarea>
            <flux:select name="form_profile" label="Bentuk formulir" required>
                @foreach (\App\Enums\ServiceFormProfile::cases() as $profile)
                    <option value="{{ $profile->value }}" @selected(old('form_profile', $service->form_profile->value) === $profile->value)>{{ $profile->label() }}</option>
                @endforeach
            </flux:select>
            <details class="premium-help"><summary>Ketentuan formulir dan dokumen</summary><p class="text-sm">Bentuk formulir tidak dapat diganti setelah ada pengajuan. LPJ dan SK menggunakan pengajuan internal dengan akun mahasiswa. LPJ memerlukan tepat satu persyaratan PDF wajib, maksimal 20 MB, sebelum menerima pengajuan. Persuratan menggunakan satu layanan aktif, internal, akses tamu, tidak rahasia, tanpa tahap persetujuan, serta tepat satu persyaratan PDF wajib maksimal 20 MB. Formulirnya melalui Kirim Surat.</p></details>
            <div class="grid gap-5 md:grid-cols-2">
                <flux:select name="submission_method" label="Jalur pengajuan" required>
                    @foreach (\App\Enums\ServiceSubmissionMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected(old('submission_method', $service->submission_method->value) === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:input name="external_url" type="url" label="URL formulir eksternal" :value="old('external_url', $service->external_url)" maxlength="2048" description="Wajib berupa HTTPS untuk jalur eksternal. Pengajuan internal yang sudah ada tetap diproses di LPKA." />
                <flux:input name="external_cta_label" label="Teks tombol formulir eksternal" :value="old('external_cta_label', $service->external_cta_label)" maxlength="100" description="Jika kosong, gunakan Isi formulir." />
            </div>
</section><section id="service-step-2" data-premium-panel="information" class="av3-stage"><h2><span class="av3-step-number">2</span> Bagian Penanggung Jawab</h2>                <flux:select name="division_id" label="Penanggung jawab">
                    <option value="">LPKA / tingkat lembaga</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division->id }}" @selected(old('division_id', $service->division_id) == $division->id)>{{ $division->code }} — {{ $division->name }}{{ $division->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </flux:select><p class="av3-muted">Bagian menentukan lingkup Kepala Bagian; penugasan ini tidak mengubah kewenangan historis.</p></section>
            @if($showProposalLpj)
            <section class="av3-panel space-y-4" aria-label="Kebijakan Proposal dan LPJ" data-premium-panel="settings">
                <h2 class="text-lg font-semibold">Proposal Kegiatan → LPJ</h2>
                <p class="av3-muted">Aktifkan hanya untuk layanan Proposal Kegiatan. Berlaku untuk pengajuan baru; pengajuan historis tidak berubah. Tanggal selesai aktual diverifikasi Admin sebelum tenggat mulai ditampilkan.</p>
                <flux:select name="proposal_lpj_enabled" label="Tindak lanjut LPJ"><option value="0" @selected(!old('proposal_lpj_enabled', $service->proposal_lpj_enabled))>Tidak diaktifkan</option><option value="1" @selected(old('proposal_lpj_enabled', $service->proposal_lpj_enabled))>Aktif untuk proposal baru</option></flux:select>
                <flux:select name="lpj_service_type_id" label="Layanan LPJ tujuan"><option value="">Pilih layanan LPJ yang siap</option>@foreach ($lpjTargets as $lpjTarget)<option value="{{ $lpjTarget->id }}" @selected(old('lpj_service_type_id', $service->lpj_service_type_id) == $lpjTarget->id)>{{ $lpjTarget->name }}</option>@endforeach</flux:select>
                <flux:input type="number" name="lpj_deadline_days" label="Tenggat setelah kegiatan selesai (hari kalender)" min="1" max="365" :value="old('lpj_deadline_days', $service->lpj_deadline_days ?? 7)" required />
                <p class="av3-muted">Batas pukul 23.59 WIB. LPJ terlambat tetap dapat dikirim. LPJ tujuan harus memakai bagian yang sama, satu PDF wajib maksimal 20 MB, dan workflow yang sudah dikonfigurasi.</p>
            </section>
            @endif
            <flux:button type="submit" variant="primary">Simpan informasi</flux:button>
        </form>
        @if ($service->exists)
            @include('service-master.proposal-routing-settings')
            @include('service-master.photo-form')

            <section id="service-step-3" data-premium-panel="requirements" class="av3-stage space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2><span class="av3-step-number">3</span> Persyaratan Dokumen</h2><flux:button :href="route('services.requirements.create', $service)" size="sm">Tambah persyaratan</flux:button></div>
                <div class="min-w-0">
                    <x-dashboard-table label="Persyaratan dokumen layanan"><table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase text-zinc-500"><tr><th scope="col" class="py-3 pe-4">Urutan</th><th scope="col" class="py-3 pe-4">Dokumen</th><th scope="col" class="py-3 pe-4">Ketentuan</th><th scope="col" class="py-3 pe-4">Ekstensi / ukuran</th><th scope="col" class="py-3"><span class="sr-only">Tindakan</span></th></tr></thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($service->requirements as $requirement)
                                <tr>
                                    <td class="py-3 pe-4">{{ $requirement->sort_order }}</td>
                                    <td class="py-3 pe-4 font-medium">{{ $requirement->name }}<p class="text-xs font-normal text-zinc-500">{{ $requirement->document_code }}</p></td>
                                    <td class="py-3 pe-4">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</td>
                                    <td class="py-3 pe-4">{{ implode(', ', $requirement->allowed_extensions) }}<p class="text-xs text-zinc-500">Maks. {{ $requirement->max_size_mb }} MB</p></td>
                                    <td class="py-3 text-right"><div class="flex justify-end gap-4"><a class="underline underline-offset-4" href="{{ route('services.requirements.edit', [$service, $requirement]) }}">Edit</a><form method="POST" action="{{ route('services.requirements.destroy', [$service, $requirement]) }}" onsubmit="return confirm('Hapus persyaratan dari konfigurasi layanan?')" data-confirm-message="Hapus persyaratan dari konfigurasi layanan?" data-confirm-danger>@csrf @method('DELETE')<button class="text-red-700 underline underline-offset-4 dark:text-red-400" type="submit">Hapus</button></form></div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-management-empty title="Belum ada persyaratan dokumen" description="Tambahkan dokumen sesuai ketentuan layanan. Layanan standar dapat tidak memerlukan dokumen." :href="route('services.requirements.create', $service)" action="Tambah persyaratan" /></td></tr>
                            @endforelse
                        </tbody>
                    </table></x-dashboard-table>
                </div>
            </section>
            <section id="service-step-4" data-premium-panel="workflow" class="av3-stage space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2><span class="av3-step-number">4</span> Alur Persetujuan</h2><flux:button :href="route('services.workflow.create', $service)" size="sm">Tambah tahap</flux:button></div>
                <flux:text>Urutan peninjauan dapat berbeda untuk setiap layanan. Kepala Bagian ditentukan berdasarkan bagian layanan.</flux:text>
                @if(!$service->acceptsInternalSubmissions())
                    <p class="av3-notice">Jalur eksternal mengarah ke formulir resmi. Visualisasi tidak menambahkan tahap persetujuan internal.</p>
                @elseif($service->form_profile === \App\Enums\ServiceFormProfile::CORRESPONDENCE)
                    <p class="av3-notice">Persuratan memakai verifikasi dan disposisi yang tersedia, tanpa tahap persetujuan otomatis.</p>
                @endif
                <x-admin-workflow :steps="$service->workflowSteps" :division-name="$service->division?->name" :editable="true"/>
            </section>
        @else
            <section id="service-step-3" data-premium-panel="requirements" class="av3-stage"><h2><span class="av3-step-number">3</span> Persyaratan Dokumen</h2><p class="av3-muted">Simpan layanan terlebih dahulu, kemudian tambahkan dokumen sesuai persyaratan resmi.</p></section>
            <section id="service-step-4" data-premium-panel="workflow" class="av3-stage"><h2><span class="av3-step-number">4</span> Alur Persetujuan</h2><p class="av3-muted">Simpan layanan sebelum mengatur tahap sesuai keputusan institusi.</p></section>
        @endif
<section id="service-step-5" data-premium-panel="settings" class="av3-stage space-y-4">
<h2><span class="av3-step-number">5</span> Publikasi dan Kesiapan</h2>
<p class="av3-muted">Pengaturan ini disimpan bersama Informasi Layanan. Indikator langkah membantu navigasi; kesiapan operasional tetap ditentukan pemeriksaan sistem.</p>            <div class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
                @foreach (['is_public' => 'Tampilkan di katalog publik', 'is_active' => 'Layanan aktif', 'allow_guest' => 'Izinkan pengajuan tamu', 'is_confidential' => 'Layanan rahasia', 'requires_complete_profile' => 'Wajibkan profil mahasiswa lengkap sebelum pengajuan'] as $field => $label)
                    <input form="service-settings-form" type="hidden" name="{{ $field }}" value="0">
                    <label class="flex items-center gap-2"><input form="service-settings-form" type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $service->$field)) class="size-4">{{ $label }}</label>
                @endforeach
            </div>
<div class="av3-actions"><button type="submit" form="service-settings-form" class="av3-button">Simpan layanan</button><a href="{{ route('services.index') }}" class="av3-link">Kembali</a></div>
@if($service->exists)
            <section class="space-y-3 border-t border-zinc-200 pt-5">
                <h2 class="font-medium">Kesiapan dan status layanan</h2>
                <p class="text-sm">{{ app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service) ? 'Siap menerima pengajuan' : 'Perlu konfigurasi / aktivasi' }}</p>
                <ul class="list-disc space-y-1 pl-5 text-sm">@foreach(app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->missing($service) as $message)<li>{{ $message }}</li>@endforeach</ul>
                @include('service-master.lifecycle-actions')
                <form method="POST" action="{{ route('services.lifecycle', [$service, 'archive']) }}" data-confirm-message="Arsipkan layanan ini? Pengajuan dan dokumen historis tetap dipertahankan.">@csrf<button class="av3-button av3-button-soft" type="submit">Arsipkan layanan</button></form>
                @if(!$service->canSafelyDelete())<p class="av3-notice">Penghapusan permanen diblokir karena layanan masih memiliki dependensi. Gunakan nonaktifkan atau arsipkan.</p>@endif
                <p class="text-sm text-zinc-500">Arsip tetap terhubung dengan riwayat. Hapus permanen hanya tersedia jika tidak ada pengajuan atau dependensi historis; konfigurasi milik layanan ikut dihapus.</p>
            </section>
@endif
</section>
    </div>
</x-layouts::app>

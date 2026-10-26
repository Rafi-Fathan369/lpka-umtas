<x-layouts::app :title="$service->exists ? 'Kelola Layanan' : 'Tambah Layanan'">
    <div class="dashboard-page av3-page v4-workspace mx-auto max-w-5xl space-y-8" data-service-workspace data-premium-tabs data-service-methods>
        <header>
            <a href="{{ route('services.index') }}" class="text-sm underline underline-offset-4">Manajemen Layanan</a>
            <x-dashboard-heading class="mt-3">{{ $service->exists ? $service->name : 'Tambah layanan' }}</x-dashboard-heading>
            <flux:text class="mt-2">Atur konfigurasi layanan. Nonaktifkan layanan untuk menghentikan ketersediaannya.</flux:text>
            @if($service->usesAchievementRegister())<p class="av3-notice mt-3">Katalog layanan ini membuka Prestasi Mandiri: data langsung tercatat dan diverifikasi PMB, tanpa approval Proposal/LPJ. URL eksternal lama dipertahankan sebagai referensi.</p><a class="text-sm underline" href="{{ route('achievements.index') }}">Buka Prestasi Mandiri</a>@endif
        </header>
        @include('service-master.feedback')
        @if($activeInternalCount ?? 0)<p class="av3-notice" role="note">Ada {{ $activeInternalCount }} pengajuan internal yang belum selesai. Perubahan metode berlaku untuk pengajuan baru; riwayat dan proses yang sudah ada tetap dipertahankan.</p>@endif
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
            <div data-service-internal-only><flux:select name="form_profile" label="Bentuk formulir" required>
                @foreach (\App\Enums\ServiceFormProfile::cases() as $profile)
                    <option value="{{ $profile->value }}" @selected(old('form_profile', $service->form_profile->value) === $profile->value)>{{ $profile->label() }}</option>
                @endforeach
            </flux:select>
            <p class="av3-muted">Profil dan persyaratan pengajuan historis tetap dipertahankan.</p></div>
            @include('service-master.method-fields')
            @if($service->form_profile === \App\Enums\ServiceFormProfile::STANDARD && $service->acceptsInternalSubmissions())
                <input type="hidden" name="collect_letter_type" value="0">
                <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="collect_letter_type" value="1" @checked(old('collect_letter_type', $service->collect_letter_type))> Tampilkan pilihan jenis surat pada pengajuan baru</label>
            @endif
</section><section id="service-step-2" data-premium-panel="information" class="av3-stage"><h2><span class="av3-step-number">2</span> Bagian Penanggung Jawab</h2>                <flux:select name="division_id" label="Penanggung jawab">
                    <option value="">LPKA / tingkat lembaga</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division->id }}" @selected(old('division_id', $service->division_id) == $division->id)>{{ $division->code }} — {{ $division->name }}{{ $division->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </flux:select><p class="av3-muted">Bagian menentukan lingkup Kepala Bagian; penugasan ini tidak mengubah kewenangan historis.</p></section>
            <flux:button type="submit" variant="primary">Simpan informasi</flux:button>
        </form>
        @if ($service->exists)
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
            <section id="service-step-4" data-premium-panel="workflow" data-service-internal-only class="av3-stage space-y-4">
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

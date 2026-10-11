<x-layouts::app :title="$service->exists ? 'Kelola Layanan' : 'Tambah Layanan'">
    <div class="dashboard-page mx-auto max-w-5xl space-y-8">
        <header>
            <a href="{{ route('services.index') }}" class="text-sm underline underline-offset-4">Manajemen Layanan</a>
            <x-dashboard-heading class="mt-3">{{ $service->exists ? $service->name : 'Tambah layanan' }}</x-dashboard-heading>
            <flux:text class="mt-2">Atur konfigurasi layanan. Nonaktifkan layanan untuk menghentikan ketersediaannya.</flux:text>
        </header>
        @include('service-master.feedback')
        <form method="POST" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" class="space-y-5">
            @csrf
            @if ($service->exists) @method('PUT') @endif
            <div class="grid gap-5 md:grid-cols-2">
                <flux:input name="name" label="Nama layanan" :value="old('name', $service->name)" required maxlength="255" />
                <flux:select name="division_id" label="Penanggung jawab">
                    <option value="">LPKA / tingkat lembaga</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division->id }}" @selected(old('division_id', $service->division_id) == $division->id)>{{ $division->code }} — {{ $division->name }}{{ $division->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </flux:select>
                <flux:input name="code" label="Kode layanan" :value="old('code', $service->code)" description="Huruf kapital, angka, tanda hubung, atau garis bawah." required maxlength="255" />
                <flux:input name="slug" label="Slug" :value="old('slug', $service->slug)" description="Huruf kecil dan angka, dipisahkan tanda hubung." required maxlength="255" />
            </div>
            <flux:textarea name="description" label="Deskripsi" rows="3">{{ old('description', $service->description) }}</flux:textarea>
            <flux:select name="form_profile" label="Bentuk formulir" required>
                @foreach (\App\Enums\ServiceFormProfile::cases() as $profile)
                    <option value="{{ $profile->value }}" @selected(old('form_profile', $service->form_profile->value) === $profile->value)>{{ $profile->label() }}</option>
                @endforeach
            </flux:select>
            <p class="text-sm">Bentuk formulir tidak dapat diganti setelah ada pengajuan. LPJ dan SK menggunakan pengajuan internal dengan akun mahasiswa. LPJ memerlukan tepat satu persyaratan PDF wajib, maksimal 20 MB, sebelum menerima pengajuan. Persuratan menggunakan satu layanan aktif, internal, akses tamu, tidak rahasia, tanpa tahap persetujuan, serta tepat satu persyaratan PDF wajib maksimal 20 MB. Formulirnya melalui Kirim Surat.</p>
            <div class="grid gap-5 md:grid-cols-2">
                <flux:select name="submission_method" label="Jalur pengajuan" required>
                    @foreach (\App\Enums\ServiceSubmissionMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected(old('submission_method', $service->submission_method->value) === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:input name="external_url" type="url" label="URL formulir eksternal" :value="old('external_url', $service->external_url)" maxlength="2048" description="Wajib berupa HTTPS untuk jalur eksternal. Pengajuan internal yang sudah ada tetap diproses di LPKA." />
                <flux:input name="external_cta_label" label="Teks tombol formulir eksternal" :value="old('external_cta_label', $service->external_cta_label)" maxlength="100" description="Jika kosong, gunakan Isi formulir." />
            </div>
            <div class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
                @foreach (['is_public' => 'Tampilkan di katalog publik', 'is_active' => 'Layanan aktif', 'allow_guest' => 'Izinkan pengajuan tamu', 'is_confidential' => 'Layanan rahasia'] as $field => $label)
                    <input type="hidden" name="{{ $field }}" value="0">
                    <label class="flex items-center gap-2"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $service->$field)) class="size-4">{{ $label }}</label>
                @endforeach
            </div>
            <flux:button type="submit" variant="primary">Simpan layanan</flux:button>
        </form>
        @if ($service->exists)
            <section class="space-y-3 border-t border-zinc-200 pt-5">
                <h2 class="font-medium">Kesiapan dan status layanan</h2>
                <p class="text-sm">{{ app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service) ? 'Siap menerima pengajuan' : 'Perlu konfigurasi / aktivasi' }}</p>
                <ul class="list-disc space-y-1 pl-5 text-sm">@foreach(app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->missing($service) as $message)<li>{{ $message }}</li>@endforeach</ul>
                <div class="flex flex-wrap gap-4">
                @foreach(['deactivate' => 'Nonaktifkan', 'archive' => 'Arsipkan', 'reactivate' => 'Reaktivasi setelah valid', 'delete' => 'Hapus tanpa dependensi'] as $operation => $label)
                    @if($operation !== 'delete' || $service->canSafelyDelete())
                    <form method="POST" action="{{ route('services.lifecycle', [$service, $operation]) }}" @if($operation === 'delete') onsubmit="return confirm('Hapus layanan tanpa konfigurasi atau pengajuan?')" @endif data-confirm-message="Terapkan perubahan status layanan yang dipilih?">@csrf<flux:button type="submit" size="sm">{{ $label }}</flux:button></form>
                    @endif
                @endforeach
                </div>
                <p class="text-sm text-zinc-500">Arsip tetap terhubung dengan riwayat. Hapus permanen hanya tersedia jika tidak ada pengajuan, persyaratan atau tahap workflow.</p>
            </section>
            <section class="space-y-4 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <div class="flex flex-wrap items-center justify-between gap-3"><flux:heading size="lg">Persyaratan dokumen</flux:heading><flux:button :href="route('services.requirements.create', $service)" size="sm">Tambah persyaratan</flux:button></div>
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
                                <tr><td colspan="5" class="py-5 text-zinc-500">Belum ada persyaratan dokumen.</td></tr>
                            @endforelse
                        </tbody>
                    </table></x-dashboard-table>
                </div>
            </section>
            <section class="space-y-4 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <div class="flex flex-wrap items-center justify-between gap-3"><flux:heading size="lg">Tahap workflow</flux:heading><flux:button :href="route('services.workflow.create', $service)" size="sm">Tambah tahap</flux:button></div>
                <flux:text>Urutan peninjauan dapat berbeda untuk setiap layanan. Kepala Bagian ditentukan berdasarkan bagian layanan.</flux:text>
                <div class="min-w-0">
                    <x-dashboard-table label="Tahap workflow layanan"><table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase text-zinc-500"><tr><th scope="col" class="py-3 pe-4">Urutan</th><th scope="col" class="py-3 pe-4">Tahap</th><th scope="col" class="py-3 pe-4">Penanggung jawab</th><th scope="col" class="py-3 pe-4">Ketentuan</th><th scope="col" class="py-3"><span class="sr-only">Tindakan</span></th></tr></thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($service->workflowSteps as $step)
                                <tr>
                                    <td class="py-3 pe-4">{{ $step->step_order }}</td><td class="py-3 pe-4 font-medium">{{ $step->name }}</td><td class="py-3 pe-4">{{ str_replace('_', ' ', ucfirst($step->role_key)) }}</td><td class="py-3 pe-4">{{ $step->is_required ? 'Wajib' : 'Opsional' }}</td>
                                    <td class="py-3 text-right"><div class="flex justify-end gap-4"><a class="underline underline-offset-4" href="{{ route('services.workflow.edit', [$service, $step]) }}">Edit</a><form method="POST" action="{{ route('services.workflow.destroy', [$service, $step]) }}" onsubmit="return confirm('Hapus tahap dari konfigurasi workflow?')" data-confirm-message="Hapus tahap dari konfigurasi workflow?" data-confirm-danger>@csrf @method('DELETE')<button class="text-red-700 underline underline-offset-4 dark:text-red-400" type="submit">Hapus</button></form></div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-5 text-zinc-500">Belum ada tahap workflow. Tambahkan tahap sesuai proses layanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table></x-dashboard-table>
                </div>
            </section>
        @endif
    </div>
</x-layouts::app>

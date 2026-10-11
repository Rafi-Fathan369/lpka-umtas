    @if(session('setup_messages'))<ul class="list-disc space-y-2 pl-5 text-sm">@foreach(session('setup_messages') as $message)<li>{{ $message }}</li>@endforeach</ul>@endif
    <p class="text-sm">Pilih bagian dan workflow sesuai keputusan institusi untuk layanan yang belum dibuat. Konfigurasi yang sudah ada dipertahankan dan dikelola melalui Manajemen Layanan. LPJ dan persuratan menggunakan satu PDF; persyaratan SK dapat disesuaikan setelah setup.</p>
    <form method="POST" action="{{ route('services.operational-setup.store') }}" class="space-y-6" data-confirm-message="Terapkan pilihan operasional layanan yang diisi sesuai keputusan institusi?" onsubmit="return confirm('Terapkan pilihan operasional layanan yang diisi sesuai keputusan institusi?')">@csrf
        @foreach(['lpj' => ['LPJ', 'LPJ / Laporan Kegiatan'], 'sk' => ['ORMAWA_SK', 'SK Kepengurusan ORMAWA'], 'correspondence' => ['CORRESPONDENCE', 'Kirim Surat']] as $key => [$profile, $label])
        <section class="space-y-4 border-t border-zinc-200 pt-5"><h2 class="text-xl font-semibold">{{ $label }}</h2>
            @php($records = $configured->filter(fn ($service) => $service->form_profile->value === $profile))
            @if($records->isNotEmpty())
                @foreach($records as $service)<p class="text-sm"><a class="underline" href="{{ route('services.edit', $service) }}">{{ $service->name }}</a> · {{ $service->division?->name ?? 'LPKA / tingkat lembaga' }} · {{ app(\App\Services\PublicWebsite\ServiceIntakeAvailability::class)->ready($service) ? 'Siap menerima pengajuan' : 'Perlu konfigurasi / aktivasi' }}</p>@endforeach
            @else
                @if($key === 'correspondence')<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="correspondence_institution" value="1" @checked(old('correspondence_institution'))>Buat Kirim Surat tingkat LPKA (diterima Super Admin)</label>@else<flux:select :name="$key.'_division'" label="Bagian penanggung jawab"><option value="">Belum ditentukan — tunda pembuatan</option>@foreach($divisions as $division)<option value="{{ $division->code }}" @selected(old($key.'_division') === $division->code)>{{ $division->code }} — {{ $division->name }}</option>@endforeach</flux:select>@endif
                @if($key !== 'correspondence')<flux:select :name="$key.'_workflow'" label="Workflow yang disetujui institusi"><option value="">Pilih workflow</option><option value="division" @selected(old($key.'_workflow') === 'division')>Verifikasi Admin → Kepala Bagian → Selesai</option><option value="head" @selected(old($key.'_workflow') === 'head')>Verifikasi Admin → Kepala Bagian → Kepala LPKA → Selesai</option></flux:select>@endif
                @if($key === 'sk')<flux:input name="sk_requirement" label="Nama dokumen wajib awal pengajuan SK" :value="old('sk_requirement')" maxlength="255" description="PDF maksimal 20 MB. Tambahkan atau ubah persyaratan melalui Manajemen Layanan sesuai ketentuan institusi." />@endif
            @endif
        </section>
        @endforeach
        <p class="text-sm">Setup juga menonaktifkan record legacy PINJAM yang teridentifikasi dan mengubah record PREST internal ke Google Form yang disetujui. Konfigurasi eksternal yang sudah diubah administrator dipertahankan.</p>
        <flux:button type="submit" variant="primary">Terapkan pilihan operasional</flux:button>
    </form>

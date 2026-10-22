<x-layouts::app :title="'Konfigurasi '.$label">
<div class="dashboard-page av3-page mx-auto max-w-4xl space-y-6">
    <header class="v4-intro"><div><a class="av3-link" href="{{ route('services.index') }}">Pusat layanan</a><p class="av3-eyebrow">Profil belum dikonfigurasi</p><x-dashboard-heading>{{ $label }}</x-dashboard-heading><p class="av3-muted mt-2">Tetapkan pilihan sesuai keputusan lembaga. Layanan yang sudah ada selalu dipertahankan.</p></div><x-management-illustration /></header>
    @include('service-master.feedback')
    <section class="av3-panel"><h2>Penanggung jawab dan proses resmi</h2>
        <form class="av3-form" method="POST" action="{{ route('services.profiles.store', $profile) }}" data-confirm-message="Buat {{ $label }} sesuai pilihan institusi ini? Periksa penanggung jawab dan prosesnya sebelum melanjutkan.">@csrf
            <flux:select :name="$profile.'_division'" label="Bagian penanggung jawab"><option value="">Pilih bagian sesuai keputusan lembaga</option>@foreach($divisions as $division)<option value="{{ $division->code }}" @selected(old($profile.'_division') === $division->code)>{{ $division->code }} — {{ $division->name }}</option>@endforeach</flux:select>
            @if($profile === 'correspondence')
                <label class="av3-confirm"><input type="checkbox" name="correspondence_institution" value="1" @checked(old('correspondence_institution'))>Atau pilih tingkat LPKA tanpa bagian. Kosongkan pilihan bagian di atas.</label><p class="av3-notice">Satu PDF wajib, maksimal 20 MB. Klasifikasi dan disposisi tetap melalui persuratan; tidak ditambahkan persetujuan Kepala LPKA.</p>
            @else
                <flux:select :name="$profile.'_workflow'" label="Alur persetujuan yang disetujui" required><option value="">Pilih alur resmi</option><option value="division" @selected(old($profile.'_workflow') === 'division')>Admin → Kepala Bagian → Selesai</option><option value="head" @selected(old($profile.'_workflow') === 'head')>Admin → Kepala Bagian → Kepala LPKA → Selesai</option></flux:select>
                @if($profile === 'sk')<flux:input name="sk_requirement" label="Nama dokumen wajib awal pengajuan SK" :value="old('sk_requirement')" required maxlength="255" /><p class="av3-notice">Dokumen awal berupa PDF maksimal 20 MB. Persyaratan berikutnya dikelola pada layanan yang sama. Pemohon tetap memilih ORMAWA aktif; SK resmi diterbitkan melalui proses yang tersedia.</p>@else<p class="av3-notice">LPJ menggunakan tepat satu PDF wajib maksimal 20 MB. Tidak ditambahkan tenggat atau hubungan otomatis dengan proposal.</p>@endif
            @endif
            <div class="av3-actions"><button class="av3-button" type="submit">Buat dan kelola layanan</button><a class="av3-link" href="{{ route('services.index') }}">Kembali</a></div>
        </form>
    </section>
</div></x-layouts::app>

<x-layouts::app title="Tanda tangan & stempel">
    <section class="dashboard-page account-workspace mx-auto max-w-6xl" data-account-settings>
        @include('partials.settings-heading')
        @include('service-master.feedback')
        <x-settings.layout heading="Tanda tangan & stempel" subheading="Simpan sekali untuk digunakan saat menandatangani PDF.">
            <form method="POST" enctype="multipart/form-data" action="{{ route('signing-settings.store') }}" class="profile-form">
                @csrf
                @foreach(['signature'=>'Tanda tangan Kepala LPKA', 'stamp'=>'Stempel LPKA (opsional)'] as $kind=>$label)
                    <section class="profile-form-section">
                        <label class="account-label" for="saved-{{ $kind }}">{{ $label }}</label>
                        @if(isset($assets[$kind]))<img class="signing-settings-preview" src="{{ route('signing-settings.image', $assets[$kind]) }}" alt="{{ $label }} tersimpan" />@else<p class="account-description">Belum diatur.</p>@endif
                        <input id="saved-{{ $kind }}" type="file" name="{{ $kind }}" accept="image/png,image/jpeg" class="block w-full text-sm" />
                        @if($kind === 'stamp' && isset($assets[$kind]))<label class="document-confirm"><input type="checkbox" name="remove_stamp" value="1"> Hapus stempel aktif</label>@endif
                    </section>
                @endforeach
                <p class="account-description">PNG/JPG, maksimal 4 MB dan 3000 × 3000 piksel. Gambar hanya dapat dipakai oleh akun Anda setelah ACC akhir.</p>
                <flux:button type="submit" variant="primary">Simpan gambar</flux:button>
            </form>
        </x-settings.layout>
    </section>
</x-layouts::app>

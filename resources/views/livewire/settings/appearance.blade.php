<section class="dashboard-page mx-auto max-w-6xl">
    @include('partials.settings-heading')
    <x-settings.layout heading="Preferensi tampilan" subheading="Pilihan tampilan tersimpan pada browser yang Anda gunakan.">
        <p class="mb-4 text-sm">Ruang kerja LPKA menggunakan tampilan terang pada semua ukuran layar. Preferensi berikut tetap disimpan dan digunakan pada halaman lain yang mendukung tema.</p>
        <flux:radio.group x-data label="Tema" variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">Terang</flux:radio>
            <flux:radio value="dark" icon="moon">Gelap</flux:radio>
            <flux:radio value="system" icon="computer-desktop">Ikuti perangkat</flux:radio>
        </flux:radio.group>
    </x-settings.layout>
</section>

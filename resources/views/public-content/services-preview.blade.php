<section class="sm:col-span-2 space-y-3" data-service-hero-preview>
    <h2 class="font-semibold">Preview foto hero Ajukan Layanan</h2>
    <p class="text-sm text-zinc-600">Gunakan foto resmi yang disetujui untuk publik. Geser posisi horizontal/vertikal untuk menentukan focal point. Preview memakai crop yang sama; periksa juga layar HP. Menghapus foto mengembalikan ilustrasi. Berkas lama tetap disimpan.</p>
    <div class="service-hero-preview" data-preview-frame>
        @php($heroAvailable = app(\App\Services\PublicWebsite\PublicMedia::class)->path($record->getAttribute('services_hero_image')) !== null)
        <img data-preview-photo @if($heroAvailable) src="{{ route('public-content.media-preview', [$section, $record->getKey(), 'services_hero_image']) }}" @else hidden @endif alt="Preview komposisi foto hero">
        <x-service-portal-art data-preview-fallback :hidden="$heroAvailable" />
        <div data-preview-shade></div>
    </div>
    <p class="text-xs text-zinc-600" data-preview-message aria-live="polite">Preview berubah sebelum disimpan; website publik berubah setelah Simpan.</p>
</section>

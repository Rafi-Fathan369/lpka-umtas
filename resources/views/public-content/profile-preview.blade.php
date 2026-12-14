@php
    $profilePhotoField = $section === 'organization' ? 'photo' : 'banner_image';
    $profilePhotoPrefix = $section === 'organization' ? 'photo' : 'banner';
    $profilePhotoAvailable = app(\App\Services\PublicWebsite\PublicMedia::class)->path($record->getAttribute($profilePhotoField)) !== null;
@endphp
<section class="profile-editor sm:col-span-2" data-profile-photo-editor data-photo-field="{{ $profilePhotoField }}" data-photo-prefix="{{ $profilePhotoPrefix }}">
    <div>
        <h2 class="font-semibold">{{ $section === 'organization' ? 'Komposisi portrait' : 'Komposisi banner profil' }}</h2>
        <p class="mt-2 text-sm text-zinc-600">Unggah foto resmi, lalu geser posisi horizontal dan vertikal. Berkas asli tetap utuh. Simpan untuk menerapkan perubahan.</p>
        <p class="mt-2 text-xs text-zinc-600" data-profile-photo-message aria-live="polite">Preview sebelum disimpan.</p>
    </div>
    <div class="profile-editor-frame {{ $section === 'organization' ? 'is-portrait' : '' }}">
        <img data-profile-photo @if($profilePhotoAvailable) src="{{ route('public-content.media-preview', [$section, $record->getKey(), $profilePhotoField]) }}" @else hidden @endif alt="Preview komposisi foto profil">
        <span data-profile-photo-fallback @if($profilePhotoAvailable) hidden @endif>{{ $section === 'organization' ? 'Avatar inisial saat foto belum tersedia' : 'Identitas LPKA saat banner belum tersedia' }}</span>
    </div>
</section>

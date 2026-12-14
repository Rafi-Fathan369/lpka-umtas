@php
    $savedPhoto = app(\App\Services\PublicWebsite\PublicMedia::class)->path($service->photo_path);
    $previewX = max(0, min(100, (int) old('photo_x', $service->photo_x ?? 50)));
    $previewY = max(0, min(100, (int) old('photo_y', $service->photo_y ?? 50)));
    $previewShade = max(0, min(70, (int) old('photo_shade', $service->photo_shade ?? 35))) / 100;
@endphp
<section class="av3-stage service-photo-settings" data-premium-panel="information" aria-labelledby="service-photo-title">
    <h2 id="service-photo-title">Foto layanan</h2>
    <p class="av3-muted">Gunakan foto asli untuk kartu dan halaman detail layanan. Posisi dan shade hanya mengatur tampilan; foto asli tetap utuh.</p>
    <form method="POST" action="{{ route('services.photo.update', $service) }}" enctype="multipart/form-data" data-service-photo-form>
        @csrf
        <div class="av3-actions mb-3" aria-label="Rasio preview foto"><button type="button" class="av3-button av3-button-soft" data-photo-ratio="card" aria-pressed="true">Preview Kartu</button><button type="button" class="av3-button av3-button-soft" data-photo-ratio="hero" aria-pressed="false">Preview Hero</button></div>
        <div class="service-photo-editor">
            <div class="service-photo-preview" data-service-photo-preview style="--service-photo-x: {{ $previewX }}%; --service-photo-y: {{ $previewY }}%; --service-photo-shade: {{ $previewShade }}">
                <img data-record-photo src="{{ $savedPhoto ? route('services.photo.preview', $service) : '' }}" alt="Preview foto layanan" width="960" height="540" @if(!$savedPhoto) hidden @endif />
                <div data-record-fallback @if($savedPhoto) hidden @endif><x-service-visual-art /></div>
                <span data-record-shade aria-hidden="true" @if(!$savedPhoto) hidden @endif></span>
            </div>
            <div class="space-y-4">
                <div><label for="service-photo" class="block text-sm font-medium">{{ $savedPhoto ? 'Ganti foto' : 'Upload foto' }}</label><input id="service-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="service-photo-help" /><p id="service-photo-help" class="av3-muted">JPG, PNG, atau WebP. Maksimal 5 MB; 6000 × 6000 piksel.</p><flux:error name="photo" /></div>
                <flux:input name="photo_alt" label="Deskripsi singkat foto" :value="old('photo_alt', $service->photo_alt)" maxlength="255" />
                @foreach(['photo_x' => 'Posisi horizontal', 'photo_y' => 'Posisi vertikal', 'photo_shade' => 'Shade navy'] as $field => $label)
                    <div><label for="service-{{ $field }}" class="text-sm font-medium">{{ $label }}</label><div class="service-photo-range"><input id="service-{{ $field }}" name="{{ $field }}" type="range" min="0" max="{{ $field === 'photo_shade' ? 70 : 100 }}" value="{{ old($field, $service->$field ?? ($field === 'photo_shade' ? 35 : 50)) }}" /><output for="service-{{ $field }}">{{ old($field, $service->$field ?? ($field === 'photo_shade' ? 35 : 50)) }}%</output></div><flux:error :name="$field" /></div>
                @endforeach
                @if($service->photo_path)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo')) />Hapus foto dan gunakan ilustrasi</label>@endif
            </div>
        </div>
        <p data-record-photo-message role="status" class="av3-muted"></p>
        <div class="av3-actions mt-4"><button type="submit" class="av3-button" data-photo-submit>Simpan foto layanan</button></div>
    </form>
</section>

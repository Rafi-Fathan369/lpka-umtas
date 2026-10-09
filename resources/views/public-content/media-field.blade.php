<div class="mt-4 space-y-3 border-l-2 border-zinc-300 pl-4">
    <p class="text-xs">{{ app(\App\Services\PublicWebsite\PublicMedia::class)->status($record->getAttribute($field)) }}</p>
    @if($record->exists && app(\App\Services\PublicWebsite\PublicMedia::class)->path($record->getAttribute($field)))
        <img src="{{ route('public-content.media-preview', [$section, $record->getKey(), $field], false) }}" alt="Preview gambar tersimpan" class="max-h-60 max-w-full rounded-md object-contain" width="320" height="240">
        <p class="text-xs">Preview admin; publikasi mengikuti status konten.</p>
    @endif
    @if($recoverable !== [])
        <details><summary class="cursor-pointer text-sm">Pulihkan dari gambar tersimpan tanpa referensi</summary>
            <p class="my-3 text-xs">Pilih hanya gambar milik konten ini. Tidak ada pemetaan otomatis; file lama dipertahankan. Daftar menampilkan maksimal 100 gambar.</p>
            <label for="reuse-{{ $field }}" class="text-sm">Gambar tersimpan</label>
            <select id="reuse-{{ $field }}" name="reuse_{{ $field }}" class="mt-2 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm"><option value="">Pertahankan gambar / unggah baru</option>@foreach($recoverable as $token => $path)<option value="{{ $token }}" @selected(old('reuse_'.$field) === $token)>Gambar {{ $loop->iteration }} — {{ basename($path) }}</option>@endforeach</select>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">@foreach($recoverable as $token => $path)<figure><img src="{{ route('public-content.media-recovery', $token, false) }}" alt="Gambar pemulihan {{ $loop->iteration }}" width="160" height="120" loading="lazy" class="h-24 w-full object-contain"><figcaption class="text-xs">Gambar {{ $loop->iteration }}</figcaption></figure>@endforeach</div>
        </details>
    @endif
    @error('reuse_'.$field)<p class="text-sm text-red-700">{{ $message }}</p>@enderror
</div>

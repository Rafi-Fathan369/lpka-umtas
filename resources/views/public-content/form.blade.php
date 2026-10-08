<x-layouts::app :title="$registry->label($section)">
<div class="mx-auto max-w-4xl space-y-6"><h1 class="text-2xl font-semibold">{{ $record->exists ? 'Edit' : 'Tambah' }} {{ $registry->label($section) }}</h1>@include('public-content.navigation')@include('service-master.feedback')<p class="text-sm text-zinc-600 dark:text-zinc-300">Isi menggunakan informasi resmi. Isi teks ditampilkan sebagai teks biasa. Tanggal publikasi mendatang belum tampil kepada publik.</p>@if($section === 'downloads')<p class="border-l-2 border-zinc-500 pl-4 text-sm">Unggah hanya dokumen yang memang ditujukan untuk publik. Dokumen pengajuan dan laporan internal tetap dikelola terpisah.</p>@endif<form method="POST" enctype="multipart/form-data" action="{{ $record->exists ? route('public-content.update', [$section, $record->getKey()]) : route('public-content.store', $section) }}" class="grid gap-5 sm:grid-cols-2">@csrf @if($record->exists) @method('PUT') @endif
@foreach($registry->fields($section) as $field => $definition)
@php
    $value = old($field, $record->getAttribute($field));
    if ($value instanceof \Carbon\CarbonInterface) { $value = $value->format('Y-m-d\TH:i'); }
    if ($value instanceof \BackedEnum) { $value = $value->value; }
@endphp
<div class="{{ in_array($definition['type'], ['textarea', 'image', 'file'], true) ? 'sm:col-span-2' : '' }}"><label for="content-{{ $field }}" class="mb-2 block text-sm font-medium">{{ $definition['label'] }}</label>
@if($definition['type'] === 'textarea')<textarea id="content-{{ $field }}" name="{{ $field }}" rows="{{ $field === 'content' ? 12 : 4 }}" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800">{{ $value }}</textarea>
@elseif($definition['type'] === 'boolean')<select id="content-{{ $field }}" name="{{ $field }}" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800"><option value="0" @selected(!$value)>Tidak</option><option value="1" @selected($value)>Ya</option></select>
@elseif($definition['type'] === 'select')<select id="content-{{ $field }}" name="{{ $field }}" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800"><option value="">Pilih jika relevan</option>@foreach($choices[$field] ?? [] as $key => $label)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $label }}</option>@endforeach</select>
@elseif(in_array($definition['type'], ['image', 'file'], true))<input id="content-{{ $field }}" name="{{ $field }}" type="file" accept="{{ $definition['type'] === 'image' ? '.jpg,.jpeg,.png,.webp' : '.pdf,.docx,.xlsx' }}" class="block w-full text-sm">@if($record->exists)<p class="mt-2 text-xs text-zinc-500">Biarkan kosong untuk mempertahankan berkas saat ini.</p>@if($definition['type'] === 'image' && $record->getAttribute($field))<label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_{{ $field }}" value="1" @checked(old('remove_'.$field))>Hapus gambar dari publikasi</label>@endif @endif
@else<input id="content-{{ $field }}" name="{{ $field }}" type="{{ $definition['type'] }}" value="{{ $value }}" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800">
@endif
@error($field)<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
@endforeach
<div class="flex gap-3 sm:col-span-2"><flux:button type="submit" variant="primary">Simpan</flux:button><flux:button :href="route('public-content.index', $section)">Kembali</flux:button></div></form></div>
</x-layouts::app>

<x-layouts::app :title="$agenda->exists ? 'Edit Agenda' : 'Buat Agenda'">
<div class="dashboard-page mx-auto max-w-4xl space-y-6">
    <a href="{{ route('agendas.index') }}" class="text-sm underline">Agenda & Kalender</a><x-dashboard-heading class="text-2xl font-semibold">{{ $agenda->exists ? 'Edit Agenda' : 'Buat Agenda' }}</x-dashboard-heading>
    @include('service-master.feedback')
    @unless(app(\App\Policies\AgendaPolicy::class)->administrator(auth()->user()))
        <p class="text-sm">Kelola agenda dalam lingkup kewenangan Anda. Agenda publik aktif dan publikasi lampiran memerlukan peninjauan serta persetujuan Super Admin; simpan sebagai internal atau draf publik.</p>
    @endunless
    <p class="text-sm text-zinc-600">Tanggal dan jam menggunakan WIB (Asia/Jakarta). Agenda baru secara bawaan internal dan nonaktif. Lampiran dipublikasikan melalui persetujuan terpisah setelah ditinjau.</p>
    <form method="POST" enctype="multipart/form-data" action="{{ isset($letterSource) ? route('correspondence.agenda.store', $letterSource) : ($agenda->exists ? route('agendas.update', $agenda) : route('agendas.store')) }}" class="grid gap-5 sm:grid-cols-2">
        @csrf @if($agenda->exists) @method('PUT') @endif
        <div class="sm:col-span-2"><label for="agenda-title" class="mb-2 block text-sm">Judul</label><input id="agenda-title" name="title" required maxlength="255" value="{{ old('title', $agenda->title) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="agenda-category" class="mb-2 block text-sm">Kategori</label><select id="agenda-category" name="category" required class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900">@foreach(\App\Enums\AgendaCategory::cases() as $category)<option value="{{ $category->value }}" @selected(old('category', $agenda->category?->value) === $category->value)>{{ $category->label() }}</option>@endforeach</select></div>
        <div><label for="agenda-division" class="mb-2 block text-sm">Bagian (opsional)</label><select id="agenda-division" name="division_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900">@unless(auth()->user()->hasRole('kepala_bagian'))<option value="">LPKA / tingkat lembaga</option>@endunless@foreach($divisions as $division)<option value="{{ $division->id }}" @selected((string)old('division_id', $agenda->division_id) === (string)$division->id)>{{ $division->name }}</option>@endforeach</select></div>
        @foreach(['start' => 'Mulai', 'end' => 'Selesai (opsional, berpasangan)'] as $prefix => $label)
            @php($date = $agenda->getAttribute($prefix.'_at')?->setTimezone('Asia/Jakarta'))
            <div><label for="agenda-{{ $prefix }}-date" class="mb-2 block text-sm">Tanggal {{ $label }}</label><input id="agenda-{{ $prefix }}-date" type="date" name="{{ $prefix }}_date" @required($prefix === 'start') min="1900-01-01" max="2100-12-31" value="{{ old($prefix.'_date', $date?->format('Y-m-d')) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
            <div><label for="agenda-{{ $prefix }}-time" class="mb-2 block text-sm">Jam {{ $label }} (WIB)</label><input id="agenda-{{ $prefix }}-time" type="time" name="{{ $prefix }}_time" @required($prefix === 'start') value="{{ old($prefix.'_time', $date?->format('H:i')) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        @endforeach
        <div><label for="agenda-visibility" class="mb-2 block text-sm">Visibilitas</label><select id="agenda-visibility" name="visibility" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900">@foreach(\App\Enums\AgendaVisibility::cases() as $visibility)<option value="{{ $visibility->value }}" @selected(old('visibility', $agenda->visibility->value) === $visibility->value)>{{ $visibility->label() }}</option>@endforeach</select></div>
        <div><label for="agenda-active" class="mb-2 block text-sm">Status</label><select id="agenda-active" name="is_active" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-zinc-900"><option value="0" @selected(!old('is_active', $agenda->is_active))>Nonaktif</option><option value="1" @selected(old('is_active', $agenda->is_active))>Aktif</option></select></div>
        <div class="sm:col-span-2"><label for="agenda-location" class="mb-2 block text-sm">Lokasi (opsional)</label><input id="agenda-location" name="location" maxlength="255" value="{{ old('location', $agenda->location) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div class="sm:col-span-2"><label for="agenda-description" class="mb-2 block text-sm">Deskripsi (opsional)</label><textarea id="agenda-description" name="description" rows="5" maxlength="50000" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2">{{ old('description', $agenda->description) }}</textarea></div>
        @if(!isset($letterSource))
        <div class="sm:col-span-2"><label for="agenda-file" class="mb-2 block text-sm">Lampiran PDF (opsional, maksimal 20 MB)</label><input id="agenda-file" name="file" type="file" accept=".pdf" class="w-full text-sm"><p class="mt-2 text-xs text-zinc-600">Lampiran baru selalu privat. Penggantian mempertahankan versi lama dan mencabut persetujuan publik.</p></div>
        @else
        <p class="sm:col-span-2 text-sm">Tinjau informasi sebelum menyimpan. Surat asal dan PDF tetap privat; lampiran agenda dapat ditambahkan melalui proses terpisah.</p>
        @endif
        <div class="sm:col-span-2"><flux:button type="submit" variant="primary">Simpan Agenda</flux:button></div>
    </form>
</div>
</x-layouts::app>

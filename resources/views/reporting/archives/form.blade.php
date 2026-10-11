<x-layouts::app :title="$archive->exists ? 'Edit arsip laporan' : 'Unggah laporan'">
<div class="dashboard-page mx-auto max-w-4xl space-y-6">
    @include('reporting.navigation')
    <x-dashboard-heading class="text-2xl font-semibold">{{ $archive->exists ? 'Edit arsip laporan' : 'Unggah laporan' }}</x-dashboard-heading>
    @include('service-master.feedback')
    <form method="POST" enctype="multipart/form-data" action="{{ $archive->exists ? route('report-archives.update', $archive) : route('report-archives.store') }}" class="grid gap-5 sm:grid-cols-2">
        @csrf
        @if($archive->exists)
            @method('PUT')
        @endif
        <div class="sm:col-span-2"><label for="report-title" class="mb-2 block text-sm">Judul</label><input id="report-title" name="title" required maxlength="255" value="{{ old('title', $archive->title) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="report-type" class="mb-2 block text-sm">Jenis laporan</label><select id="report-type" name="report_type_id" required class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="">Pilih jenis</option>
            @foreach($types as $type)
                <option value="{{ $type->id }}" @selected((string) old('report_type_id', $archive->report_type_id) === (string) $type->id)>{{ $type->name }}</option>
            @endforeach
        </select></div>
        <div><label for="report-division" class="mb-2 block text-sm">Bagian</label><select id="report-division" name="division_id" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800">@unless(auth()->user()->hasRole('kepala_bagian'))<option value="">LPKA — seluruh lembaga</option>@endunless
            @foreach($divisions as $division)
                <option value="{{ $division->id }}" @selected((string) old('division_id', $archive->division_id) === (string) $division->id)>{{ $division->name }}</option>
            @endforeach
        </select></div>
        <div><label for="report-year" class="mb-2 block text-sm">Tahun</label><input id="report-year" type="number" name="year" required min="1900" max="2200" value="{{ old('year', $archive->year) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        <div><label for="report-period-type" class="mb-2 block text-sm">Jenis periode</label><select id="report-period-type" name="reporting_period_type" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800">
            @foreach(\App\Models\ReportArchive::PERIODS as $value => $label)
                <option value="{{ $value }}" @selected(old('reporting_period_type', $archive->reporting_period_type) === $value)>{{ $label }}</option>
            @endforeach
        </select></div>
        @foreach(['period' => 'Keterangan periode', 'document_number' => 'Nomor dokumen'] as $field => $label)
            <div><label for="report-{{ $field }}" class="mb-2 block text-sm">{{ $label }} (opsional)</label><input id="report-{{ $field }}" name="{{ $field }}" maxlength="{{ $field === 'period' ? 100 : 255 }}" value="{{ old($field, $archive->getAttribute($field)) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        @endforeach
        @foreach(['period_start' => 'Awal periode', 'period_end' => 'Akhir periode', 'document_date' => 'Tanggal dokumen'] as $field => $label)
            <div><label for="report-{{ $field }}" class="mb-2 block text-sm">{{ $label }} (opsional)</label><input id="report-{{ $field }}" type="date" name="{{ $field }}" value="{{ old($field, $archive->getAttribute($field)?->format('Y-m-d')) }}" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2"></div>
        @endforeach
        <div><label for="report-active" class="mb-2 block text-sm">Status arsip</label><select id="report-active" name="is_active" class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 dark:bg-zinc-800"><option value="1" @selected(old('is_active', $archive->is_active))>Aktif</option><option value="0" @selected(!old('is_active', $archive->is_active))>Nonaktif</option></select></div>
        <div class="sm:col-span-2"><label for="report-description" class="mb-2 block text-sm">Deskripsi (opsional)</label><textarea id="report-description" name="description" rows="4" maxlength="10000" class="w-full rounded-md border border-zinc-300 bg-transparent px-3 py-2">{{ old('description', $archive->description) }}</textarea></div>
        <div class="sm:col-span-2"><label for="report-file" class="mb-2 block text-sm">Berkas {{ $archive->exists ? 'pengganti (opsional)' : '(wajib)' }}</label><input id="report-file" type="file" name="file" accept=".pdf,.docx,.xlsx" @required(!$archive->exists) class="block w-full text-sm"><p class="mt-2 text-xs text-zinc-500">PDF, DOCX, XLSX maksimal 20 MB. Berkas pengganti disimpan sebagai versi baru.</p></div>
        <div class="sm:col-span-2"><flux:button type="submit" variant="primary">Simpan arsip</flux:button></div>
    </form>
</div>
</x-layouts::app>

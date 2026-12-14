<x-layouts::app title="Persyaratan Layanan">
    <div class="dashboard-page mx-auto max-w-3xl space-y-6">
        <header><a class="text-sm underline underline-offset-4" href="{{ route('services.edit', $service) }}">{{ $service->name }}</a><x-dashboard-heading class="mt-3">{{ $requirement->exists ? 'Edit persyaratan' : 'Tambah persyaratan' }}</x-dashboard-heading></header>
        @include('service-master.feedback')
        <form method="POST" action="{{ $requirement->exists ? route('services.requirements.update', [$service, $requirement]) : route('services.requirements.store', $service) }}" class="space-y-5">
            @csrf
            @if ($requirement->exists) @method('PUT') @endif
            <div class="grid gap-5 md:grid-cols-2">
                <flux:input name="name" label="Nama dokumen" :value="old('name', $requirement->name)" required />
                <flux:input name="document_code" label="Kode dokumen" :value="old('document_code', $requirement->document_code)" required description="Kode unik dalam layanan; gunakan huruf kapital." />
                <flux:input type="number" name="sort_order" label="Urutan tampil" min="0" max="4294967295" :value="old('sort_order', $requirement->sort_order)" required />
                <flux:input type="number" name="max_size_mb" label="Ukuran maksimal (MB)" min="0.01" max="999999.99" step="0.01" :value="old('max_size_mb', $requirement->max_size_mb)" required />
            </div>
            <flux:textarea name="description" label="Deskripsi" rows="3">{{ old('description', $requirement->description) }}</flux:textarea>
            <fieldset class="space-y-3"><legend class="text-sm font-medium">Ekstensi yang diizinkan</legend><div class="flex flex-wrap gap-x-6 gap-y-3">
                @php($selectedExtensions = old('allowed_extensions', $requirement->allowed_extensions))
                @foreach ($extensions as $extension)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allowed_extensions[]" value="{{ $extension }}" @checked(in_array($extension, is_array($selectedExtensions) ? $selectedExtensions : [])) class="size-4">{{ strtoupper($extension) }}</label>
                @endforeach
            </div></fieldset>
            <input type="hidden" name="is_required" value="0"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_required" value="1" @checked(old('is_required', $requirement->is_required)) class="size-4">Dokumen wajib</label>
            <div class="flex gap-3"><flux:button type="submit" variant="primary">Simpan persyaratan</flux:button><flux:button :href="route('services.edit', $service)" variant="ghost">Batal</flux:button></div>
        </form>
    </div>
</x-layouts::app>

<x-layouts::app title="Tambah Layanan">
    <div class="dashboard-page av3-page mx-auto max-w-3xl space-y-6">
        <header><a class="av3-link" href="{{ route('services.index') }}">Manajemen Layanan</a><x-dashboard-heading class="mt-3">Tambah layanan</x-dashboard-heading></header>
        @include('service-master.feedback')
        <form class="av3-form premium-form" method="POST" action="{{ route('services.store') }}" data-service-methods>
            @csrf
            <flux:input name="name" label="Nama layanan" :value="old('name')" required maxlength="255" />
            <flux:input name="code" label="Kode layanan" :value="old('code')" required maxlength="255" />
            <flux:textarea name="description" label="Deskripsi" rows="4" maxlength="10000">{{ old('description') }}</flux:textarea>
            <flux:select name="division_id" label="Bagian penanggung jawab">
                <option value="">LPKA / tingkat lembaga</option>
                @foreach($divisions as $division)<option value="{{ $division->id }}" @selected((string) old('division_id') === (string) $division->id)>{{ $division->code }} — {{ $division->name }}</option>@endforeach
            </flux:select>
            @include('service-master.method-fields')
            <div class="av3-actions"><button class="av3-button" type="submit">Simpan</button><a class="av3-button av3-button-soft" href="{{ route('services.index') }}">Batal</a></div>
        </form>
    </div>
</x-layouts::app>

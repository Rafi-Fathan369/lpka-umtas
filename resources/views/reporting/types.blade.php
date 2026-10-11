<x-layouts::app title="Jenis laporan">
<div class="dashboard-page mx-auto max-w-4xl space-y-6">
    @include('reporting.navigation')
    <x-dashboard-heading class="text-2xl font-semibold">Jenis laporan</x-dashboard-heading>
    <p class="text-sm text-zinc-500">Nonaktifkan jenis yang tidak digunakan. Arsip yang sudah ada tetap dipertahankan.</p>
    @include('service-master.feedback')
    @foreach($types as $type)
        <form method="POST" action="{{ route('report-types.update', $type) }}" class="grid gap-4 border-t border-zinc-300 pt-5 sm:grid-cols-2">
            @csrf
            @method('PUT')
            @include('reporting.type-fields', ['prefix' => 'type-'.$type->id])
            <div class="sm:col-span-2"><flux:button type="submit">Simpan jenis</flux:button></div>
        </form>
    @endforeach
    {{ $types->links() }}
    <section class="border-t border-zinc-300 pt-6"><h2 class="mb-5 text-xl font-medium">Tambah jenis laporan</h2><form method="POST" action="{{ route('report-types.store') }}" class="grid gap-4 sm:grid-cols-2">
        @csrf
        @include('reporting.type-fields', ['type' => new \App\Models\ReportType(['is_active' => true]), 'prefix' => 'new-type'])
        <div class="sm:col-span-2"><flux:button type="submit" variant="primary">Tambah jenis</flux:button></div>
    </form></section>
</div>
</x-layouts::app>

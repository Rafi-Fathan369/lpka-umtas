<x-layouts::app title="Buat Pengajuan">
    <div class="mx-auto max-w-3xl space-y-6">
        <header><a href="{{ route('submissions.index') }}" class="text-sm underline">Pengajuan saya</a><flux:heading size="xl" class="mt-3">Buat pengajuan</flux:heading></header>
        @include('submissions.form')
    </div>
</x-layouts::app>

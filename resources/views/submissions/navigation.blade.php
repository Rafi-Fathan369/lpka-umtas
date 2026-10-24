@if(auth()->user()->hasRole('super_admin') && !auth()->user()->hasAnyRole(['mahasiswa', 'kepala_bagian']))
<nav class="submission-hub-tabs" aria-label="Navigasi pemeriksaan layanan">
    @can('reviewAny', \App\Models\Submission::class)
        <a href="{{ route('workflow.queue', ['scope' => 'all']) }}" @if(request('scope') === 'all') aria-current="page" @endif wire:navigate>Layanan internal</a>
        <a href="{{ route('workflow.queue') }}" @if(request('scope') !== 'all') aria-current="page" @endif wire:navigate>Antrean saya</a>
    @endcan
</nav>
@endif

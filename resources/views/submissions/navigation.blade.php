@if(auth()->user()->hasRole('super_admin') && !auth()->user()->hasAnyRole(['mahasiswa', 'kepala_bagian']))
<nav class="submission-hub-tabs" aria-label="Navigasi Pengajuan dan LPJ">
    @if(app(\App\Services\Submissions\ProposalV5::class)->administrator(auth()->user()))<a href="{{ route('submission-follow-ups') }}" @if(request()->routeIs('submission-follow-ups')) aria-current="page" @endif>Perlu Tindakan Admin</a>@endif
    @can('reviewAny', \App\Models\Submission::class)
        <a href="{{ route('workflow.queue', ['scope' => 'all']) }}" @if(request()->routeIs('workflow.queue') && request('scope') === 'all') aria-current="page" @endif wire:navigate>Semua pengajuan</a>
        <a href="{{ route('workflow.queue') }}" @if(request()->routeIs('workflow.queue') && !request('status') && request('scope') !== 'all') aria-current="page" @endif wire:navigate>Semua antrean</a>
        @foreach(['SUBMITTED' => 'Pengajuan Baru', 'IN_REVIEW' => 'Menunggu Pemeriksaan', 'REVISED' => 'Revisi Masuk'] as $tabStatus => $tabLabel)
            <a href="{{ route('workflow.queue', array_filter(['status' => $tabStatus, 'q' => request('q')])) }}" @if(request()->routeIs('workflow.queue') && request('status') === $tabStatus) aria-current="page" @endif wire:navigate>{{ $tabLabel }} @if(request()->routeIs('workflow.queue'))<span>{{ $counts[$tabStatus] ?? 0 }}</span>@endif</a>
        @endforeach
    @endcan
    @can('monitorProposals', \App\Models\Submission::class)
        <a href="{{ route('submissions.proposals') }}" @if(request()->routeIs('submissions.proposals')) aria-current="page" @endif wire:navigate>Monitoring Proposal–LPJ</a>
    @endcan
</nav>
@endif

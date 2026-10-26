<x-layouts::app title="Arsip Administrasi">
    <div class="dashboard-page av3-page archive-workspace mx-auto max-w-7xl space-y-6">
        <header><x-dashboard-heading>Arsip Administrasi</x-dashboard-heading><p class="mt-2 text-sm">Temukan dokumen pengajuan, salinan bertanda tangan, dan surat keluar.</p></header>
        @include('service-master.feedback')
        <nav class="submission-hub-tabs" aria-label="Jenis arsip">
            @if($canSubmissions)<a href="{{ route('administrative-archive.index') }}" @if($tab === 'submissions') aria-current="page" @endif wire:navigate>Arsip Pengajuan</a>@endif
            @if($canOutgoing)<a href="{{ route('administrative-archive.index', ['tab' => 'outgoing']) }}" @if($tab === 'outgoing') aria-current="page" @endif wire:navigate>Surat Keluar</a>@endif
        </nav>
        <form method="GET" action="{{ route('administrative-archive.index') }}" class="archive-filters" data-archive-tab="{{ $tab }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="archive-filter-main">
                <div class="archive-search"><flux:input name="q" :label="$tab === 'outgoing' ? 'Cari surat atau tujuan' : 'Cari judul, nama, atau nomor'" maxlength="100" :value="$filters['q'] ?? ($filters['title'] ?? '')" /></div>
                @if($tab === 'submissions')<flux:select name="kind" label="Jenis dokumen"><option value="">Semua jenis</option>@foreach(\App\Enums\AdministrativeDocumentKind::cases() as $kind)@if($kind !== \App\Enums\AdministrativeDocumentKind::SURAT_KELUAR)<option value="{{ $kind->value }}" @selected(($filters['kind'] ?? '') === $kind->value)>{{ $kind->label() }}</option>@endif@endforeach</flux:select>@endif
                <flux:input name="year" type="number" label="Tahun" min="1900" max="9999" :value="$filters['year'] ?? ''" />
                <div class="archive-filter-actions"><flux:button type="submit" variant="primary">Cari arsip</flux:button><a class="av3-link" href="{{ route('administrative-archive.index', ['tab' => $tab]) }}">Reset</a></div>
            </div>
            @if($tab === 'submissions')
                <details class="archive-more-filters" @if(collect($filters)->only(['division_id', 'ormawa_id', 'submitter', 'status'])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty() || (isset($filters['is_active']) && !$filters['is_active'])) open @endif>
                    <summary>Filter lainnya</summary>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <flux:select name="division_id" label="Bagian"><option value="">Semua dalam akses</option>@foreach($divisions as $division)<option value="{{ $division->id }}" @selected(($filters['division_id'] ?? '') == $division->id)>{{ $division->code }} ? {{ $division->name }}</option>@endforeach</flux:select>
                        <flux:select name="ormawa_id" label="ORMAWA"><option value="">Semua ORMAWA</option>@foreach($ormawas as $ormawa)<option value="{{ $ormawa->id }}" @selected(($filters['ormawa_id'] ?? '') == $ormawa->id)>{{ $ormawa->name }}</option>@endforeach</flux:select>
                        <flux:input name="submitter" label="Pemohon" maxlength="100" :value="$filters['submitter'] ?? ''" />
                        <flux:select name="status" label="Status pengajuan"><option value="">Semua yang diarsipkan</option><option value="APPROVED" @selected(($filters['status'] ?? '') === 'APPROVED')>Disetujui</option><option value="COMPLETED" @selected(($filters['status'] ?? '') === 'COMPLETED')>Selesai</option></flux:select>
                        <flux:select name="is_active" label="Tampilkan arsip"><option value="1" @selected(($filters['is_active'] ?? '1') == '1')>Aktif</option><option value="0" @selected(($filters['is_active'] ?? '1') == '0')>Disembunyikan</option></flux:select>
                    </div>
                </details>
            @endif
        </form>
        @if($tab === 'outgoing')
            @include('administrative-archive.outgoing')
        @else
            @include('administrative-archive.entries')
        @endif
    </div>
</x-layouts::app>

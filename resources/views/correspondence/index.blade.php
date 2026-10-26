<x-layouts::app title="Persuratan">
    <div class="dashboard-page av3-page mx-auto max-w-7xl space-y-6">
        <header>
            <x-dashboard-heading>Persuratan</x-dashboard-heading>
            <p class="mt-2 text-sm text-zinc-600">Periksa pengajuan surat dan pantau prosesnya dari satu halaman.</p>
        </header>
        @include('service-master.feedback')
        <nav class="submission-hub-tabs" aria-label="Jenis persuratan">
            <a href="{{ route('correspondence.index') }}" @if($tab === 'requests') aria-current="page" @endif wire:navigate>Pengajuan Surat</a>
            <a href="{{ route('correspondence.index', ['tab' => 'incoming']) }}" @if($tab === 'incoming') aria-current="page" @endif wire:navigate>Surat Masuk &amp; Disposisi</a>
        </nav>
        @if($tab === 'requests')
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-zinc-600">Surat yang diajukan mahasiswa. Buka pengajuan untuk melihat PDF dan tahap pemeriksaannya.</p>
                @foreach($configuredServices as $configured)
                    @can('update', $configured)<a class="av3-link" href="{{ route('services.edit', $configured) }}">Atur layanan {{ $configured->name }}</a>@endcan
                @endforeach
                @if($configuredServices->isEmpty())
                    @can('viewAny', \App\Models\ServiceType::class)<a class="av3-link" href="{{ route('services.index') }}">Kelola layanan surat</a>@endcan
                @endif
            </div>
            <form method="GET" action="{{ route('correspondence.index') }}" class="av3-filters v4-filter-panel">
                <input type="hidden" name="tab" value="requests">
                <div><label for="request-q">Judul, pemohon, atau nomor</label><input id="request-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="255"></div>
                <div><label for="request-type">Jenis surat</label><select id="request-type" name="letter_type"><option value="">Semua jenis</option>@foreach(\App\Enums\SubmissionLetterType::cases() as $type)<option value="{{ $type->value }}" @selected(($filters['letter_type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></div>
                <div><label for="request-status">Status</label><select id="request-status" name="status"><option value="">Semua status</option>@foreach(['SUBMITTED'=>'Baru', 'IN_REVIEW'=>'Dalam pemeriksaan', 'REVISED'=>'Revisi dikirim', 'REVISION_REQUIRED'=>'Menunggu revisi', 'APPROVED'=>'Disetujui', 'COMPLETED'=>'Selesai', 'REJECTED'=>'Ditolak'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="request-scope">Tampilkan</label><select id="request-scope" name="scope"><option value="all" @selected(($filters['scope'] ?? 'all') === 'all')>Semua surat</option><option value="queue" @selected(($filters['scope'] ?? '') === 'queue')>Menunggu saya</option></select></div>
                <button class="av3-button" type="submit">Terapkan</button><a class="av3-link" href="{{ route('correspondence.index') }}">Reset</a>
            </form>
            <x-submission-records :submissions="$submissions" label="Daftar pengajuan surat" :show-applicant="true" :show-division="true" :show-stage="true" empty-message="Belum ada pengajuan surat sesuai pilihan ini." />
        @else
            <p class="text-sm text-zinc-600">Surat masuk untuk verifikasi penerimaan dan disposisi. Kepala Bagian dan Kepala LPKA melihat surat yang didisposisikan kepada mereka.</p>
            @include('correspondence.incoming')
        @endif
        {{ $submissions->links() }}
    </div>
</x-layouts::app>

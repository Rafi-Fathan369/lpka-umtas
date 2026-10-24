<div class="student-achievements">
    <header class="student-ach-hero">
        <div>
            <p class="student-ach-kicker">DASHBOARD MAHASISWA</p>
            <p class="student-ach-greeting">Halo, {{ auth()->user()->name }}.</p>
            <x-dashboard-heading>Perjalanan Prestasimu</x-dashboard-heading>
            <p>Pantau pencapaian, status verifikasi, dan peringkat prestasimu di UMTAS.</p>
        </div>
        <div class="student-ach-actions">
            @can('create', \App\Models\Achievement::class)<a class="student-ach-button is-primary" href="{{ route('achievements.create') }}" wire:navigate><span aria-hidden="true">+</span> Tambah Prestasi</a>@endcan
            @can('viewStudentServices', \App\Models\User::class)<a class="student-ach-button" href="{{ route('student-services.index') }}" wire:navigate>Ajukan Layanan</a>@endcan
        </div>
        <x-sidebar-icon name="trophy" class="student-ach-hero-icon" />
    </header>

    @if(!$overview['available'])
        <p class="student-ach-empty" role="status">Akses Prestasi belum tersedia untuk akun ini. Hubungi Admin LPKA.</p>
    @else
        @php
            $personal = $overview['personal'];
            $periodLabel = $personal['period'] ? 'Tahun Ajaran '.\App\Services\Achievements\PublicAchievementDisplay::year($personal['period']->name) : 'Belum ada tahun ajaran aktif';
            $points = \App\Services\Achievements\PublicAchievementDisplay::points($personal['cents']);
        @endphp
        <dl class="student-ach-metrics" aria-label="Ringkasan prestasi">
            @foreach(['total' => ['Total Prestasi', 'trophy'], 'pending' => ['Menunggu Verifikasi', 'files'], 'verified' => ['Terverifikasi', 'check']] as $key => [$label, $icon])
                <div><dt><x-sidebar-icon :name="$icon" />{{ $label }}</dt><dd>{{ number_format($overview['stats'][$key], 0, ',', '.') }}</dd><p>Seluruh periode · entri aktif</p>@if($key === 'pending' && $overview['stats']['corrections'])<a href="#student-corrections">{{ $overview['stats']['corrections'] }} Perlu Perbaikan</a>@endif</div>
            @endforeach
            <div class="student-ach-points"><dt><x-sidebar-icon name="trophy" />Total Poin</dt><dd>{{ $points }} <span>Poin</span></dd><p>{{ $periodLabel }}</p></div>
        </dl>

        <section class="student-ach-rank" aria-labelledby="student-rank-heading">
            <div class="student-ach-rank-intro"><span class="student-ach-emblem"><x-sidebar-icon name="trophy" /></span><div><p class="student-ach-kicker">PERINGKAT UNIVERSITAS</p><h2 id="student-rank-heading">Peringkat Saya</h2><p>{{ $periodLabel }}</p></div></div>
            <div class="student-ach-rank-value">@if($personal['rank'] !== null)<strong aria-label="Peringkat {{ $personal['rank'] }}">#{{ $personal['rank'] }}</strong>@else<strong class="is-unavailable">Peringkat belum tersedia.</strong>@endif</div>
            <div class="student-ach-rank-summary"><strong>{{ $points }} Poin</strong><span>{{ $overview['verifiedInPeriod'] }} prestasi terverifikasi pada tahun ajaran ini</span></div>
            @if($personal['rank'] === null)<p class="student-ach-rank-note">Poin belum dapat dihitung. Periksa periode dan aturan poin.</p>@endif
            @if($overview['leaderboardUrl'])<a class="student-ach-text-link" href="{{ $overview['leaderboardUrl'] }}">Lihat Leaderboard <x-sidebar-icon name="external" /></a>@endif
        </section>

        @include('dashboards.student-services', ['services' => $overview['services']])

        <section class="student-ach-recent" aria-labelledby="student-recent-heading">
            <header class="student-ach-section-heading"><div><p class="student-ach-kicker">PENCAPAIANMU</p><h2 id="student-recent-heading">Prestasi Terbaru</h2></div><a class="student-ach-text-link" href="{{ route('achievements.index') }}" wire:navigate>Lihat semua <x-sidebar-icon name="chevron" /></a></header>
            <ul class="student-ach-records">
                @forelse($overview['recent'] as $record)
                    @php($needsCorrection = $record->correction_required)
                    <li>
                        <span class="student-ach-record-icon"><x-sidebar-icon name="trophy" /></span>
                        <div class="student-ach-record-body"><h3><a href="{{ route('achievements.show', $record) }}" wire:navigate>{{ $record->competition }}</a></h3><p>{{ $record->level->name }} <span aria-hidden="true">·</span> {{ $record->rank->name }}</p><time datetime="{{ ($record->activity_date ?? $record->certificate_date)?->format('Y-m-d') ?? $record->year }}">{{ ($record->activity_date ?? $record->certificate_date)?->format('d/m/Y') ?? $record->year }}</time></div>
                        <div class="student-ach-record-status"><span class="student-ach-status {{ $needsCorrection ? 'is-correction' : ($record->status === 'VERIFIED' ? 'is-verified' : '') }}">{{ $needsCorrection ? 'Perlu Perbaikan' : ($record->status === 'VERIFIED' ? 'Terverifikasi' : 'Belum Diverifikasi') }}</span>@if($record->getAttribute('own_points_cents') !== null)<span class="student-ach-record-points">{{ \App\Services\Achievements\PublicAchievementDisplay::points((int) $record->getAttribute('own_points_cents')) }} Poin</span>@endif</div>
                        <div class="student-ach-record-links"><a href="{{ route('achievements.show', $record) }}" wire:navigate>Lihat Detail</a>@if($needsCorrection)@can('update', $record)<a href="{{ route('achievements.edit', $record) }}" wire:navigate>Perbaiki Data</a>@endcan @endif</div>
                    </li>
                @empty
                    <li class="student-ach-empty"><x-sidebar-icon name="trophy" /><p>Belum ada prestasi tercatat. Mulai dokumentasikan pencapaianmu.</p>@can('create', \App\Models\Achievement::class)<a class="student-ach-button is-primary" href="{{ route('achievements.create') }}" wire:navigate>Tambah Prestasi</a>@endcan</li>
                @endforelse
            </ul>
        </section>

        @if($overview['corrections']->isNotEmpty())
            <section id="student-corrections" class="student-ach-corrections" aria-labelledby="student-corrections-heading">
                <header class="student-ach-section-heading"><h2 id="student-corrections-heading"><x-sidebar-icon name="pen" />Perlu Perbaikan</h2><a href="{{ route('achievements.index', ['correction_required' => 1]) }}" wire:navigate>Lihat semua ({{ $overview['stats']['corrections'] }})</a></header>
                <ul>@foreach($overview['corrections'] as $record)<li><div><a href="{{ route('achievements.show', $record) }}" wire:navigate><strong>{{ $record->competition }}</strong></a>@php($note = $record->histories->firstWhere('revision', $record->revision)?->reason)<p>{{ $note ? \Illuminate\Support\Str::limit($note, 300) : 'Periksa catatan petugas pada detail prestasi.' }}</p></div>@can('update', $record)<a class="student-ach-button" href="{{ route('achievements.edit', $record) }}" wire:navigate>Perbaiki Data</a>@else<a href="{{ route('achievements.show', $record) }}" wire:navigate>Lihat Detail</a>@endcan</li>@endforeach</ul>
            </section>
        @endif
    @endif
    @if(!$overview['available'])@can('viewStudentServices', \App\Models\User::class)@include('dashboards.student-services', ['services' => $overview['services']])@endcan @endif
</div>

@php
    $can = fn ($ability, $arguments = []) => \Illuminate\Support\Facades\Gate::allows($ability, $arguments);
    $reportItems = [
        ['Arsip Administrasi', 'administrative-archive.index', $can('viewAny', \App\Models\AdministrativeDocumentEntry::class), request()->routeIs('administrative-archive.*')],
        ['Laporan & Arsip', 'report-archives.index', $can('viewAny', \App\Models\ReportArchive::class), request()->routeIs('report-archives.*', 'report-types.*', 'reports.*')],
        ['Laporan Sistem', 'reports.index', !$can('viewAny', \App\Models\ReportArchive::class) && $can('viewSystemReports'), request()->routeIs('reports.*')],
        ['Audit', 'audit.index', $can('viewAny', \App\Models\AuditLog::class), request()->routeIs('audit.*')],
    ];
    $otherItems = [
        ['Kuesioner', 'questionnaires.index', $can('viewAny', \App\Models\Questionnaire::class), request()->routeIs('questionnaires.*')],
        ['Website Publik', 'public-content.index', $can('managePublicContent', [\App\Models\User::class, 'news']), request()->routeIs('public-content.*') && request()->route('section') !== 'ormawas', ['section' => 'news']],
        ['Organisasi Mahasiswa', 'public-content.index', $can('managePublicContent', [\App\Models\User::class, 'ormawas']), request()->routeIs('public-content.*') && request()->route('section') === 'ormawas', ['section' => 'ormawas']],
        ['Integrasi', 'integrations.index', $can('manageIntegrations'), request()->routeIs('integrations.*')],
        ['Bantuan AI', 'ai.assistant', $can('useAi'), request()->routeIs('ai.assistant')],
        ['Pengelolaan AI', 'ai.management', $can('manageAi'), request()->routeIs('ai.management')],
    ];
    $sections = [
        ['Arsip & Laporan', 'archive', array_values(array_filter($reportItems, fn ($item) => $item[2]))],
        ['Lainnya', 'grid', array_values(array_filter($otherItems, fn ($item) => $item[2]))],
    ];
    $submissionActive = request()->routeIs('workflow.*', 'submissions.*');
@endphp
<nav class="workspace-sidebar-nav admin-sidebar-nav" aria-label="Menu layanan" data-workspace-navigation>
    <div class="workspace-nav-section">
        <p class="workspace-nav-label">Ruang kerja</p>
        @can('viewDashboard', \App\Models\User::class)<a class="admin-nav-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="home"/><span>Dashboard</span></a>@endcan
        @can('reviewAny', \App\Models\Submission::class)<a class="admin-nav-link" href="{{ route('workflow.queue') }}" @if($submissionActive) aria-current="page" @endif wire:navigate><x-sidebar-icon name="files"/><span>Pemeriksaan Pengajuan</span></a>@endcan
        @can('viewAny', \App\Models\LetterDetail::class)<a class="admin-nav-link" href="{{ route('correspondence.index') }}" @if(request()->routeIs('correspondence.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="mail"/><span>Persuratan</span></a>@endcan
        @can('viewAny', \App\Models\InternalTask::class)<a class="admin-nav-link" href="{{ route('internal-tasks.index') }}" @if(request()->routeIs('internal-tasks.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="briefcase"/><span>Penugasan Internal</span></a>@endcan
    </div>
    @if($can('viewAny', \App\Models\Achievement::class) || $can('viewAny', \App\Models\Agenda::class) || $can('viewAny', \App\Models\ServiceType::class))
        <div class="workspace-nav-section">
            <p class="workspace-nav-label">Pengelolaan</p>
            @can('viewAny', \App\Models\Achievement::class)<a class="admin-nav-link" href="{{ route('achievements.index') }}" @if(request()->routeIs('achievements.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="trophy"/><span>Prestasi Mandiri</span></a>@endcan
            @can('viewAny', \App\Models\Agenda::class)<a class="admin-nav-link" href="{{ route('agendas.index') }}" @if(request()->routeIs('agendas.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="calendar"/><span>Agenda & Kalender</span></a>@endcan
            @can('viewAny', \App\Models\ServiceType::class)<a class="admin-nav-link" href="{{ route('services.index') }}" @if(request()->routeIs('services.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="sliders"/><span>Manajemen Layanan</span></a>@endcan
        </div>
    @endif
    @foreach($sections as [$sectionLabel, $sectionIcon, $items])
        @if(count($items))
            @php($sectionActive = collect($items)->contains(fn ($item) => $item[3]))
            <details class="admin-nav-group" name="workspace-sections" data-workspace-nav-group @if($sectionActive) data-active open @endif>
                <summary class="admin-nav-link"><x-sidebar-icon :name="$sectionIcon"/><span>{{ $sectionLabel }}</span><x-sidebar-icon name="chevron" class="admin-nav-chevron"/></summary>
                <div class="admin-nav-panel"><ul>@foreach($items as $item)<li><a href="{{ route($item[1], $item[4] ?? []) }}" @if($item[3]) aria-current="page" @endif wire:navigate>{{ $item[0] }}</a></li>@endforeach</ul></div>
            </details>
        @endif
    @endforeach
    <a class="admin-nav-link workspace-account-link" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit', 'security.edit', 'appearance.edit', 'signing-settings.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="user"/><span>Pengaturan Akun</span></a>
</nav>

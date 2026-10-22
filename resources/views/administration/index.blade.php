@php
    $can = fn ($ability, $arguments = []) => \Illuminate\Support\Facades\Gate::allows($ability, $arguments);
    $groups = [
        ['label' => 'Surat & Penugasan', 'icon' => 'briefcase', 'items' => [
            ['Kontak WhatsApp Admin', 'submission-settings', $can('manage-settings') && app(\App\Services\Submissions\ProposalV5::class)->administrator(auth()->user()), request()->routeIs('submission-settings')],
            ['Persuratan', 'correspondence.index', $can('viewAny', \App\Models\LetterDetail::class), request()->routeIs('correspondence.*')],
            ['Penugasan Internal', 'internal-tasks.index', $can('viewAny', \App\Models\InternalTask::class), request()->routeIs('internal-tasks.*')],
            ['Integrasi', 'integrations.index', $can('manageIntegrations'), request()->routeIs('integrations.*')],
            ['Bantuan AI', 'ai.assistant', $can('useAi'), request()->routeIs('ai.assistant')],
            ['Pengelolaan AI', 'ai.management', $can('manageAi'), request()->routeIs('ai.management')],
        ]],
        ['label' => 'Konten Website', 'icon' => 'globe', 'items' => [
            ['CMS Website', 'public-content.index', $can('managePublicContent', [\App\Models\User::class, 'pages']), request()->routeIs('public-content.*') && !in_array(request()->route('section'), ['news', 'ormawas']), ['section' => 'pages']],
            ['Berita', 'public-content.index', $can('managePublicContent', [\App\Models\User::class, 'news']), request()->routeIs('public-content.*') && request()->route('section') === 'news', ['section' => 'news']],
            ['ORMAWA', 'public-content.index', $can('managePublicContent', [\App\Models\User::class, 'ormawas']), request()->routeIs('public-content.*') && request()->route('section') === 'ormawas', ['section' => 'ormawas']],
            ['Agenda & Kalender', 'agendas.index', $can('viewAny', \App\Models\Agenda::class), request()->routeIs('agendas.*')],
            ['Kuesioner', 'questionnaires.index', $can('viewAny', \App\Models\Questionnaire::class), request()->routeIs('questionnaires.*')],
        ]],
        ['label' => 'Arsip & Laporan', 'icon' => 'archive', 'items' => [
            ['Prestasi Mandiri', 'achievements.index', $can('viewAny', \App\Models\Achievement::class), request()->routeIs('achievements.*')],
            ['Arsip Administrasi', 'administrative-archive.index', $can('viewAny', \App\Models\AdministrativeDocumentEntry::class), request()->routeIs('administrative-archive.*')],
            ['Arsip Laporan', 'report-archives.index', $can('viewAny', \App\Models\ReportArchive::class), request()->routeIs('report-archives.*')],
            ['Laporan Sistem', 'reports.index', $can('viewSystemReports'), request()->routeIs('reports.*')],
            ['Jenis Laporan', 'report-types.index', $can('viewAny', \App\Models\ReportType::class), request()->routeIs('report-types.*')],
            ['Audit', 'audit.index', $can('viewAny', \App\Models\AuditLog::class), request()->routeIs('audit.*')],
        ]],
    ];
    $submissionActive = request()->routeIs('workflow.*', 'submissions.*');
@endphp
<x-layouts::app title="Administrasi"><div class="dashboard-page premium-admin mx-auto max-w-7xl space-y-6"><header class="premium-page-heading"><div><p class="premium-kicker">PUSAT ADMINISTRASI</p><x-dashboard-heading>Semua urusan, satu tempat.</x-dashboard-heading><p>Surat, dokumen institusi, dan publikasi website.</p></div><x-management-illustration /></header><div class="premium-admin-directory" data-premium-entrance>
@foreach($groups as $group) @php $items = array_values(array_filter($group['items'], fn ($item) => $item[2])); @endphp
@if(count($items))<section><header><x-sidebar-icon :name="$group['icon']"/><h2>{{ $group['label'] }}</h2></header><ul>@foreach($items as $item)<li><a href="{{ route($item[1], $item[4] ?? []) }}" wire:navigate><span>{{ $item[0] }}</span><x-sidebar-icon name="chevron"/></a></li>@endforeach</ul></section>@endif
@endforeach</div></div></x-layouts::app>

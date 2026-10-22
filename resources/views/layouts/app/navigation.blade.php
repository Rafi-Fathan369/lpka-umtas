@if($navigationRole === 'super_admin')
    @include('layouts.app.admin-navigation')
@else
<flux:sidebar.nav aria-label="Menu layanan">
    @can('viewAny', \App\Models\Achievement::class)<flux:sidebar.item icon="trophy" :href="route('achievements.index')" :current="request()->routeIs('achievements.*')" wire:navigate>Prestasi Mandiri</flux:sidebar.item>@endcan
    @can('viewAny', \App\Models\Submission::class)<flux:sidebar.item icon="calendar-days" :href="route('submissions.proposals')" :current="request()->routeIs('submissions.proposals')" wire:navigate>Proposal & LPJ</flux:sidebar.item>@endcan
    <flux:sidebar.group heading="Ruang kerja">
        @can('viewDashboard', \App\Models\User::class)
            <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" :aria-current="(request()->routeIs('dashboard')) ? 'page' : null" wire:navigate>Dashboard</flux:sidebar.item>
        @endcan
        @can('viewAny', \App\Models\Submission::class)
            <flux:sidebar.item icon="document-text" :href="route('submissions.index')" :current="request()->routeIs('submissions.index', 'submissions.show', 'submissions.history')" :aria-current="(request()->routeIs('submissions.index', 'submissions.show', 'submissions.history')) ? 'page' : null" wire:navigate>Pengajuan Saya</flux:sidebar.item>
        @endcan
        @can('create', \App\Models\Submission::class)
            <flux:sidebar.item icon="plus" :href="route('submissions.create')" :current="request()->routeIs('submissions.create')" :aria-current="(request()->routeIs('submissions.create')) ? 'page' : null" wire:navigate>Buat Pengajuan</flux:sidebar.item>
        @endcan
        @can('reviewAny', \App\Models\Submission::class)
            <flux:sidebar.item icon="inbox-stack" :href="route('workflow.queue')" :current="request()->routeIs('workflow.*')" :aria-current="(request()->routeIs('workflow.*')) ? 'page' : null" wire:navigate>{{ auth()->user()->hasRole('kepala_bagian') ? 'Pengajuan Masuk / Workflow' : (auth()->user()->hasRole('super_admin') ? 'Workflow / Pengajuan' : 'Menunggu Persetujuan / Workflow') }}</flux:sidebar.item>
        @endcan
        @can('viewAny', \App\Models\LetterDetail::class)
            <flux:sidebar.item icon="envelope" :href="route('correspondence.index')" :current="request()->routeIs('correspondence.*')" :aria-current="(request()->routeIs('correspondence.*')) ? 'page' : null" wire:navigate>Persuratan</flux:sidebar.item>
        @endcan
        @can('viewAny', \App\Models\InternalTask::class)
            <flux:sidebar.item icon="clipboard-document-list" :href="route('internal-tasks.index')" :current="request()->routeIs('internal-tasks.*')" :aria-current="(request()->routeIs('internal-tasks.*')) ? 'page' : null" wire:navigate>Penugasan Internal</flux:sidebar.item>
        @endcan
        <flux:sidebar.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" :aria-current="(request()->routeIs('notifications.*')) ? 'page' : null" wire:navigate>Notifikasi @if($unreadCount)<span class="ms-auto text-xs">({{ $unreadCount }})</span>@endif</flux:sidebar.item>
    </flux:sidebar.group>
    <flux:sidebar.group heading="Pengelolaan">
        @if(auth()->user()->hasRole('super_admin') && auth()->user()->can('manage-services'))
            <flux:sidebar.item icon="clipboard-document-list" :href="route('services.index')" :current="request()->routeIs('services.*')" :aria-current="(request()->routeIs('services.*')) ? 'page' : null" wire:navigate>Layanan</flux:sidebar.item>
        @endif
        @can('viewAny', \App\Models\Agenda::class)
            <flux:sidebar.item icon="calendar-days" :href="route('agendas.index')" :current="request()->routeIs('agendas.*')" :aria-current="(request()->routeIs('agendas.*')) ? 'page' : null" wire:navigate>Agenda & Kalender</flux:sidebar.item>
        @endcan
        @can('viewAny', \App\Models\Questionnaire::class)
            <flux:sidebar.item icon="clipboard-document-list" :href="route('questionnaires.index')" :current="request()->routeIs('questionnaires.*')" :aria-current="(request()->routeIs('questionnaires.*')) ? 'page' : null" wire:navigate>Kuesioner</flux:sidebar.item>
        @endcan
        @can('managePublicContent', [\App\Models\User::class, 'news'])
            <flux:sidebar.item icon="newspaper" :href="route('public-content.index', 'news')" :current="request()->routeIs('public-content.*') && request()->route('section') !== 'ormawas'" :aria-current="(request()->routeIs('public-content.*') && request()->route('section') !== 'ormawas') ? 'page' : null" wire:navigate>Website Publik</flux:sidebar.item>
        @endcan
        @can('managePublicContent', [\App\Models\User::class, 'ormawas'])
            <flux:sidebar.item icon="user-group" :href="route('public-content.index', 'ormawas')" :current="request()->routeIs('public-content.*') && request()->route('section') === 'ormawas'" :aria-current="(request()->routeIs('public-content.*') && request()->route('section') === 'ormawas') ? 'page' : null" wire:navigate>Organisasi Mahasiswa</flux:sidebar.item>
        @endcan
    </flux:sidebar.group>
    <flux:sidebar.group heading="Laporan & arsip">
        @can('viewAny', \App\Models\AdministrativeDocumentEntry::class)
            <flux:sidebar.item icon="folder" :href="route('administrative-archive.index')" :current="request()->routeIs('administrative-archive.*')" :aria-current="(request()->routeIs('administrative-archive.*')) ? 'page' : null" wire:navigate>Arsip Administrasi</flux:sidebar.item>
        @endcan
        @can('viewAny', \App\Models\ReportArchive::class)
            <flux:sidebar.item icon="folder" :href="route('report-archives.index')" :current="request()->routeIs('report-archives.*', 'report-types.*', 'reports.*')" :aria-current="(request()->routeIs('report-archives.*', 'report-types.*', 'reports.*')) ? 'page' : null" wire:navigate>Laporan & Arsip</flux:sidebar.item>
        @elsecan('viewSystemReports')
            <flux:sidebar.item icon="document-chart-bar" :href="route('reports.index')" :current="request()->routeIs('reports.*')" :aria-current="(request()->routeIs('reports.*')) ? 'page' : null" wire:navigate>Laporan Sistem</flux:sidebar.item>
        @endcan
        @can('viewAny', \App\Models\AuditLog::class)
            <flux:sidebar.item icon="list-bullet" :href="route('audit.index')" :current="request()->routeIs('audit.*')" :aria-current="(request()->routeIs('audit.*')) ? 'page' : null" wire:navigate>Audit</flux:sidebar.item>
        @endcan
    </flux:sidebar.group>
    <flux:sidebar.group heading="Akun & sistem">
        @can('manageIntegrations')
            <flux:sidebar.item icon="link" :href="route('integrations.index')" :current="request()->routeIs('integrations.*')" :aria-current="(request()->routeIs('integrations.*')) ? 'page' : null" wire:navigate>Integrasi</flux:sidebar.item>
        @endcan
        @can('useAi')
            <flux:sidebar.item icon="chat-bubble-left-right" :href="route('ai.assistant')" :current="request()->routeIs('ai.assistant')" :aria-current="(request()->routeIs('ai.assistant')) ? 'page' : null" wire:navigate>Bantuan AI</flux:sidebar.item>
        @endcan
        @can('manageAi')
            <flux:sidebar.item icon="cog-6-tooth" :href="route('ai.management')" :current="request()->routeIs('ai.management')" :aria-current="(request()->routeIs('ai.management')) ? 'page' : null" wire:navigate>Pengelolaan AI</flux:sidebar.item>
        @endcan
        <flux:sidebar.item icon="user" :href="route('profile.edit')" :current="request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')" :aria-current="(request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')) ? 'page' : null" wire:navigate>Pengaturan akun</flux:sidebar.item>
    </flux:sidebar.group>
</flux:sidebar.nav>

@endif

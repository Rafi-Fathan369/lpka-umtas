<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <div class="px-3 pb-3"><x-website-return-link /></div>
            <flux:sidebar.nav>
                @can('viewAny', \App\Models\LetterDetail::class)
                    <flux:sidebar.item icon="envelope" :href="route('correspondence.index')" :current="request()->routeIs('correspondence.*')" wire:navigate>Persuratan</flux:sidebar.item>
                @endcan
                @can('viewAny', \App\Models\Agenda::class)
                    <flux:sidebar.item icon="calendar-days" :href="route('agendas.index')" :current="request()->routeIs('agendas.*')" wire:navigate>Agenda & Kalender</flux:sidebar.item>
                @endcan
                @can('viewAny', \App\Models\AdministrativeDocumentEntry::class)
                    <flux:sidebar.item icon="folder" :href="route('administrative-archive.index')" :current="request()->routeIs('administrative-archive.*')" wire:navigate>Arsip Administrasi</flux:sidebar.item>
                @endcan
                <flux:sidebar.group heading="Layanan LPKA" class="grid">
                    @can('viewAny', \App\Models\InternalTask::class)
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('internal-tasks.index')" :current="request()->routeIs('internal-tasks.*')" wire:navigate>Penugasan Internal</flux:sidebar.item>
                    @endcan
                    @can('viewDashboard', \App\Models\User::class)
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    @endcan
                    @can('viewAny', \App\Models\Submission::class)
                        <flux:sidebar.item icon="document-text" :href="route('submissions.index')" :current="request()->routeIs('submissions.index', 'submissions.show', 'submissions.history')" wire:navigate>Pengajuan Saya</flux:sidebar.item>
                    @endcan
                    @can('create', \App\Models\Submission::class)
                        <flux:sidebar.item icon="plus" :href="route('submissions.create')" :current="request()->routeIs('submissions.create')" wire:navigate>Buat Pengajuan</flux:sidebar.item>
                    @endcan
                    @can('reviewAny', \App\Models\Submission::class)
                        <flux:sidebar.item icon="inbox-stack" :href="route('workflow.queue')" :current="request()->routeIs('workflow.*')" wire:navigate>{{ auth()->user()->hasRole('kepala_bagian') ? 'Pengajuan Masuk / Workflow' : (auth()->user()->hasRole('super_admin') ? 'Workflow / Pengajuan' : 'Menunggu Persetujuan / Workflow') }}</flux:sidebar.item>
                    @endcan
                    @if(auth()->user()->hasRole('super_admin') && auth()->user()->can('manage-services'))
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('services.index')" :current="request()->routeIs('services.*')" wire:navigate>Layanan</flux:sidebar.item>
                    @endif
                    @can('viewAny', \App\Models\Questionnaire::class)
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('questionnaires.index')" :current="request()->routeIs('questionnaires.*')" wire:navigate>Kuesioner</flux:sidebar.item>
                    @endcan
                    @php($unreadCount = auth()->user()->unreadNotifications()->count())
                    @can('viewAny', \App\Models\ReportArchive::class)
                        <flux:sidebar.item icon="folder" :href="route('report-archives.index')" :current="request()->routeIs('report-archives.*', 'report-types.*', 'reports.*')" wire:navigate>Laporan & Arsip</flux:sidebar.item>
                    @elsecan('viewSystemReports')
                        <flux:sidebar.item icon="document-chart-bar" :href="route('reports.index')" :current="request()->routeIs('reports.*')" wire:navigate>Laporan Sistem</flux:sidebar.item>
                    @endcan
                    @can('viewAny', \App\Models\AuditLog::class)
                        <flux:sidebar.item icon="list-bullet" :href="route('audit.index')" :current="request()->routeIs('audit.*')" wire:navigate>Audit</flux:sidebar.item>
                    @endcan
                    @can('manageIntegrations')
                        <flux:sidebar.item icon="link" :href="route('integrations.index')" :current="request()->routeIs('integrations.*')" wire:navigate>Integrasi</flux:sidebar.item>
                    @endcan
                    @can('useAi')
                        <flux:sidebar.item icon="chat-bubble-left-right" :href="route('ai.assistant')" :current="request()->routeIs('ai.assistant')" wire:navigate>Bantuan AI</flux:sidebar.item>
                    @endcan
                    @can('manageAi')
                        <flux:sidebar.item icon="cog-6-tooth" :href="route('ai.management')" :current="request()->routeIs('ai.management')" wire:navigate>Pengelolaan AI</flux:sidebar.item>
                    @endcan
                    @can('managePublicContent', [\App\Models\User::class, 'news'])
                        <flux:sidebar.item icon="newspaper" :href="route('public-content.index', 'news')" :current="request()->routeIs('public-content.*')" wire:navigate>Website Publik</flux:sidebar.item>
                    @endcan
                    <flux:sidebar.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" wire:navigate>Notifikasi @if($unreadCount)<span class="ms-auto text-xs">{{ $unreadCount }}</span>@endif</flux:sidebar.item>
                    @if(auth()->user()->hasAnyRole(['mahasiswa', 'kepala_bagian', 'kepala_lpka']))
                        <flux:sidebar.item icon="user" :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>Profil</flux:sidebar.item>
                    @endif
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <x-website-return-link class="ms-2" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

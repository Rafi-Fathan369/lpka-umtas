@php
    $applicationsActive = request()->routeIs('submissions.*') || (request()->routeIs('student-services.index') && request('tab') === 'applications');
    $catalogueActive = request()->routeIs('student-services.*') && !$applicationsActive;
@endphp
<nav class="workspace-sidebar-nav admin-sidebar-nav" aria-label="Menu mahasiswa" data-workspace-navigation>
    <div class="workspace-nav-section">
        <p class="workspace-nav-label">Ruang mahasiswa</p>
        @can('viewDashboard', \App\Models\User::class)<a class="admin-nav-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="home"/><span>Dashboard</span></a>@endcan
        @can('viewStudentServices', \App\Models\User::class)<a class="admin-nav-link" href="{{ route('student-services.index') }}" @if($catalogueActive) aria-current="page" @endif wire:navigate><x-sidebar-icon name="grid"/><span>Layanan LPKA</span></a>@endcan
        @can('viewAny', \App\Models\Submission::class)<a class="admin-nav-link" href="{{ route('student-services.index', ['tab' => 'applications']) }}" @if($applicationsActive) aria-current="page" @endif wire:navigate><x-sidebar-icon name="files"/><span>Pengajuan Saya</span></a>@endcan
        @can('viewAny', \App\Models\Achievement::class)<a class="admin-nav-link" href="{{ route('achievements.index') }}" @if(request()->routeIs('achievements.*')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="trophy"/><span>Prestasi Mandiri</span></a>@endcan
    </div>
    <div class="workspace-nav-section">
        <p class="workspace-nav-label">Akun & Bantuan</p>
        @can('useAi')<a class="admin-nav-link" href="{{ route('ai.assistant') }}" @if(request()->routeIs('ai.assistant')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="comment"/><span>Bantuan AI</span></a>@endcan
        <a class="admin-nav-link" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')) aria-current="page" @endif wire:navigate><x-sidebar-icon name="user"/><span>Pengaturan Akun</span></a>
    </div>
</nav>

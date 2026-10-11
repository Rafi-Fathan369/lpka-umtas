<x-layouts::app.sidebar :title="$title ?? null">
    <main id="dashboard-content" class="dashboard-main" tabindex="-1">
        @unless(request()->routeIs('dashboard'))
            <nav class="dashboard-breadcrumb" aria-label="Jejak navigasi dashboard">
                @can('viewDashboard', \App\Models\User::class)<a href="{{ route('dashboard') }}" wire:navigate>Dashboard</a><span aria-hidden="true">/</span>@endcan
                <span aria-current="page">{{ $title ?? 'Ruang kerja' }}</span>
            </nav>
        @endunless
        {{ $slot }}
    </main>
</x-layouts::app.sidebar>

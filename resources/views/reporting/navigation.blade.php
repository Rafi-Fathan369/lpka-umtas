<nav aria-label="Laporan internal" class="flex flex-wrap gap-5 border-b border-zinc-300 pb-4 text-sm dark:border-zinc-700">
    @can('viewAny', \App\Models\ReportArchive::class)
        <a href="{{ route('report-archives.index') }}" @if(request()->routeIs('report-archives.*')) aria-current="page" @endif class="underline">Arsip laporan</a>
    @endcan
    @can('viewSystemReports')
        <a href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif class="underline">Laporan sistem</a>
    @endcan
    @can('viewAny', \App\Models\ReportType::class)
        <a href="{{ route('report-types.index') }}" @if(request()->routeIs('report-types.*')) aria-current="page" @endif class="underline">Jenis laporan</a>
    @endcan
    @can('viewAny', \App\Models\AuditLog::class)
        <a href="{{ route('audit.index') }}" @if(request()->routeIs('audit.*')) aria-current="page" @endif class="underline">Audit</a>
    @endcan
</nav>

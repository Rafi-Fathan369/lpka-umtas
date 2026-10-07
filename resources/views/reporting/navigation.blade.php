<nav aria-label="Laporan internal" class="flex flex-wrap gap-5 border-b border-zinc-300 pb-4 text-sm dark:border-zinc-700">
    @can('viewAny', \App\Models\ReportArchive::class)
        <a href="{{ route('report-archives.index') }}" class="underline">Arsip laporan</a>
    @endcan
    @can('viewSystemReports')
        <a href="{{ route('reports.index') }}" class="underline">Laporan sistem</a>
    @endcan
    @can('viewAny', \App\Models\ReportType::class)
        <a href="{{ route('report-types.index') }}" class="underline">Jenis laporan</a>
    @endcan
    @can('viewAny', \App\Models\AuditLog::class)
        <a href="{{ route('audit.index') }}" class="underline">Audit</a>
    @endcan
</nav>

<div class="analytics-dashboard" data-analytics-dashboard data-endpoint="{{ route('dashboard') }}" data-default-month="{{ now('Asia/Jakarta')->month }}" data-default-year="{{ now('Asia/Jakarta')->year }}">
    <header class="analytics-heading">
        <div><p class="analytics-eyebrow">LPKA UMTAS / {{ ['super_admin' => 'OPERASIONAL', 'kepala_bagian' => 'ANALITIK BAGIAN', 'kepala_lpka' => 'EXECUTIVE OVERVIEW'][$role] }}</p>
            <x-dashboard-heading>{{ $titles[$role] }}</x-dashboard-heading>
            <p>{{ $analytics['scope'] }} <span aria-hidden="true">·</span> Data aktual layanan dan pekerjaan Anda.</p>
        </div>
        <span class="analytics-live"><span aria-hidden="true"></span>Data sistem</span>
    </header>
    @can('create', \App\Models\Achievement::class)<div class="analytics-page-actions"><a href="{{ route('achievements.create') }}"><x-sidebar-icon name="trophy"/>Tambah Prestasi</a><a href="{{ route('achievements.index', ['tab' => 'analytics']) }}">Kelola prestasi <x-sidebar-icon name="chevron"/></a></div>@endcan
    <form class="analytics-filters" method="GET" action="{{ route('dashboard') }}" data-analytics-filters aria-label="Filter dashboard">
        <div class="analytics-filter-heading"><span><x-sidebar-icon name="sliders"/>Filter dashboard</span><a href="{{ route('dashboard') }}" data-analytics-reset>Reset filter</a></div>
        <div class="analytics-filter-grid">
            <label>Periode pengajuan<select name="period"><option value="month" @selected($analytics['filters']['period'] === 'month')>Bulan ini / terpilih</option>@foreach([3,6,12] as $months)<option value="{{ $months }}" @selected((string)$analytics['filters']['period'] === (string)$months)>{{ $months }} bulan</option>@endforeach<option value="custom" @selected($analytics['filters']['period'] === 'custom')>Rentang tanggal</option></select></label>
            <label>Bulan akhir<select name="month">@foreach(range(1,12) as $month)<option value="{{ $month }}" @selected((int)($analytics['filters']['month'] ?? now('Asia/Jakarta')->month) === $month)>{{ \Carbon\CarbonImmutable::create(2026,$month,1)->locale('id')->translatedFormat('F') }}</option>@endforeach</select></label>
            <label>Tahun akhir<input type="number" name="year" min="2000" max="2100" value="{{ $analytics['filters']['year'] ?? now('Asia/Jakarta')->year }}"></label>
            <label data-analytics-custom>Dari tanggal<input type="date" name="date_from" value="{{ $analytics['filters']['date_from'] }}"></label>
            <label data-analytics-custom>Sampai tanggal<input type="date" name="date_to" value="{{ $analytics['filters']['date_to'] }}"></label>
            @if($role !== 'kepala_bagian')<label>Bagian<select name="division_id"><option value="">Semua bagian</option>@foreach($analytics['options']['divisions'] as $division)<option value="{{ $division['id'] }}" @selected((string)($analytics['filters']['division_id'] ?? '') === (string)$division['id'])>{{ $division['name'] }}</option>@endforeach</select></label>@endif
            <label>Layanan<select name="service_type_id"><option value="">Semua layanan</option>@foreach($analytics['options']['services'] as $service)<option value="{{ $service['id'] }}" @selected((string)($analytics['filters']['service_type_id'] ?? '') === (string)$service['id'])>{{ $service['name'] }}</option>@endforeach</select></label>
            <label>Status pengajuan<select name="status"><option value="">Semua status</option>@foreach(\App\Services\Dashboards\DashboardAnalyticsQuery::STATUSES as $value => $label)<option value="{{ $value }}" @selected(($analytics['filters']['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        </div>
        @if($analytics['achievements'] !== null)<div class="analytics-academic-filters"><p><x-sidebar-icon name="trophy"/>Prestasi <span>· mengikuti tahun ajaran, terpisah dari periode pengajuan</span></p><div>
            <label>Tahun ajaran<select name="academic_year_id"><option value="">Tahun ajaran aktif</option>@foreach($analytics['options']['academicYears'] as $year)<option value="{{ $year['id'] }}" @selected((string)($analytics['filters']['academic_year_id'] ?? '') === (string)$year['id'])>{{ $year['name'] }}</option>@endforeach</select></label>
            <label>Status prestasi<select name="achievement_status"><option value="">Semua status</option><option value="PENDING" @selected(($analytics['filters']['achievement_status'] ?? '') === 'PENDING')>Belum diverifikasi</option><option value="VERIFIED" @selected(($analytics['filters']['achievement_status'] ?? '') === 'VERIFIED')>Terverifikasi</option></select></label>
        </div></div>@endif
        <div class="analytics-filter-footer"><span>Ringkasan dan grafik diperbarui bersama.</span><button type="submit">Terapkan filter <x-sidebar-icon name="chevron"/></button></div>
    </form>
    <p class="analytics-feedback" data-analytics-feedback @if($errors->any()) data-error @endif role="status" aria-live="polite">{{ $errors->first() }}</p>
    <div data-analytics-content>@include('dashboards.analytics-content')</div>
</div>

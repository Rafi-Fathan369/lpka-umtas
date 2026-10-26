@php
    $titles = ['mahasiswa' => 'Dashboard Mahasiswa', 'super_admin' => 'Dashboard Super Admin', 'kepala_bagian' => 'Dashboard Kepala Bagian', 'kepala_lpka' => 'Dashboard Kepala LPKA'];
@endphp
<x-layouts::app :title="$titles[$role]">
    <div class="dashboard-page mx-auto max-w-7xl" data-dashboard-role="{{ $role }}">
        @if($role === 'mahasiswa')
            @include('dashboards.student-achievements', ['overview' => $studentDashboard])
        @else
            @include('dashboards.analytics')
        @endif
    </div>
</x-layouts::app>

@props(['label' => 'Tabel data', 'mobile' => 'scroll'])
<div {{ $attributes->class(['dashboard-table', 'dashboard-table--records' => $mobile === 'records', 'dashboard-table--compact' => $mobile === 'compact']) }}>
    <p class="dashboard-table-hint">Geser tabel untuk melihat seluruh kolom.</p>
    <div class="dashboard-table-scroll" role="region" aria-label="{{ $label }} — gulir horizontal" tabindex="0">{{ $slot }}</div>
</div>

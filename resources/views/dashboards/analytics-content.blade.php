<div class="analytics-period"><span class="analytics-period-mark" aria-hidden="true"></span><strong>Filter aktif</strong><span>{{ $analytics['periodLabel'] }} WIB</span><span>{{ $analytics['scope'] }}</span>
    @foreach(['service_type_id' => 'services', 'division_id' => 'divisions'] as $key => $option)
        @if(filled($analytics['filters'][$key] ?? null))<span>{{ collect($analytics['options'][$option])->firstWhere('id', (int)$analytics['filters'][$key])['name'] ?? 'Pilihan tidak tersedia' }}</span>@endif
    @endforeach
    @if(filled($analytics['filters']['status'] ?? null))<span>{{ \App\Services\Dashboards\DashboardAnalyticsQuery::STATUSES[$analytics['filters']['status']] ?? 'Draf' }}</span>@endif
</div>
<dl class="analytics-metrics" aria-label="Ringkasan pengajuan">
    @foreach($analytics['cards'] as $card)<div class="analytics-metric analytics-tone-{{ $card['color'] }}"><dt><span>{{ $card['label'] }}</span><x-sidebar-icon :name="$card['icon']"/></dt><dd>{{ is_int($card['value']) ? number_format($card['value'], 0, ',', '.') : $card['value'] }}</dd><div class="analytics-metric-foot">{{ in_array($card['id'], ['achievements','verified']) ? ($analytics['achievements']['period'] ?? 'Tidak tersedia') : 'Dalam periode terpilih' }}@if($card['id'] === 'queue')<a href="#analytics-actions" aria-label="Lihat antrean tindakan"><x-sidebar-icon name="chevron"/></a>@endif</div></div>@endforeach
</dl>
@if($analytics['role'] === 'kepala_bagian' && $analytics['achievements'] !== null)
    <div class="analytics-achievement-summary"><x-sidebar-icon name="trophy"/><strong>Prestasi mahasiswa</strong><span>{{ $analytics['achievements']['total'] }} tercatat</span><span>{{ $analytics['achievements']['verified'] }} terverifikasi</span><span>{{ $analytics['achievements']['pending'] }} belum diverifikasi</span><a href="{{ route('achievements.index', ['academic_year_id' => $analytics['filters']['academic_year_id']]) }}">Kelola prestasi <x-sidebar-icon name="chevron"/></a></div>
@endif
@if($analytics['achievements']['missingPoints'] ?? false)<p class="analytics-notice">Poin belum dapat dihitung. Periksa periode dan aturan poin. <a href="{{ route('achievements.index', ['tab' => 'analytics', 'academic_year_id' => $analytics['filters']['academic_year_id']]) }}">Periksa prestasi</a></p>@endif
<div class="analytics-chart-grid">
    @foreach($analytics['charts'] as $chart)
        @php($hasData = collect($chart['series'])->contains(fn($series) => array_sum($series['values']) > 0))
        <section class="analytics-panel analytics-chart-{{ $chart['id'] }}" aria-labelledby="analytics-title-{{ $chart['id'] }}">
            <header><div><h2 id="analytics-title-{{ $chart['id'] }}">{{ $chart['title'] }}</h2><p>{{ $chart['subtitle'] }}</p></div><span class="analytics-chart-symbol" aria-hidden="true"><x-sidebar-icon :name="str_starts_with($chart['id'], 'achievement') || $chart['id'] === 'ranking' ? 'trophy' : 'workflow'"/></span></header>
            <div class="analytics-chart-frame" @if(!$hasData) hidden @endif><canvas data-analytics-chart="{{ $chart['id'] }}" role="img" aria-label="{{ $chart['title'] }}. Nilai tersedia pada tabel data di bawah."></canvas></div>
            @if(!$hasData)<div class="analytics-empty"><x-sidebar-icon name="files"/><strong>Belum ada data</strong><p>Tidak ada data pada pilihan ini.</p></div>@endif
            <details class="analytics-data"><summary>Lihat data grafik</summary><div class="analytics-data-scroll" role="region" tabindex="0" aria-label="Data {{ $chart['title'] }}"><table><thead><tr><th scope="col">Kategori</th>@foreach($chart['series'] as $series)<th scope="col">{{ $series['label'] }}</th>@endforeach</tr></thead><tbody>@forelse($chart['labels'] as $index => $label)<tr><th scope="row">{{ $label }}</th>@foreach($chart['series'] as $series)<td>{{ number_format($series['values'][$index], $chart['id'] === 'ranking' ? 2 : 0, ',', '.') }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($chart['series']) + 1 }}">Belum ada data.</td></tr>@endforelse</tbody></table></div></details>
        </section>
    @endforeach
</div>
<div class="analytics-work-grid">
    <section class="analytics-panel" id="analytics-actions"><header><div><p class="analytics-eyebrow">PRIORITAS ANDA</p><h2>Perlu tindakan</h2></div><x-sidebar-icon name="bell"/></header><ul class="analytics-action-list">@forelse($analytics['actions'] as $action)<li><a href="{{ $action['url'] }}"><span class="analytics-action-icon"><x-sidebar-icon name="chevron"/></span><span><small>{{ $action['kind'] }}</small><strong>{{ $action['label'] }}</strong><span>{{ $action['status'] }}</span></span><x-sidebar-icon name="chevron"/></a></li>@empty<li class="analytics-action-empty"><x-sidebar-icon name="check"/><span>Tidak ada tindakan pada pilihan ini.</span></li>@endforelse</ul></section>
    <section class="analytics-panel"><header><div><p class="analytics-eyebrow">LAYANAN</p><h2>Pengajuan terbaru</h2></div><x-sidebar-icon name="files"/></header><ul class="analytics-action-list">@forelse($analytics['recent'] as $row)<li><a href="{{ $row['url'] }}"><span><strong>{{ $row['label'] }}</strong><span>{{ $row['status'] }}</span></span><x-sidebar-icon name="chevron"/></a></li>@empty<li class="analytics-action-empty">Belum ada pengajuan yang dapat ditampilkan.</li>@endforelse</ul></section>
</div>
<p class="analytics-definition">Pengajuan dihitung dari tanggal dikirim; draf tidak disertakan. Data rahasia pada ringkasan lembaga hanya berupa jumlah. Grafik prestasi dan peringkat mengikuti tahun ajaran terpilih.</p>
<script type="application/json" data-analytics-payload>{!! \Illuminate\Support\Js::encode($analytics['charts']) !!}</script>

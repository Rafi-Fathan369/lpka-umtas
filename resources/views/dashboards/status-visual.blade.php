@if($metrics['total'] > 0)
<section class="av3-panel v4-status-overview" aria-labelledby="status-overview-title"><div><p class="av3-eyebrow">Keadaan pengajuan saat ini</p><h2 id="status-overview-title">Komposisi status</h2><p class="av3-muted">Seluruh pengajuan terkirim. Jumlah mencakup layanan rahasia tanpa identitas; tindakan tetap mengikuti antrean berwenang.</p></div><div class="v4-bars">
@foreach(['submitted' => ['Pengajuan baru', 'amber'], 'in_review' => ['Dalam peninjauan / revisi dikirim', 'blue'], 'revision_required' => ['Perlu revisi', 'violet'], 'completed' => ['Selesai', 'teal'], 'rejected' => ['Ditolak', 'red']] as $statusKey => [$statusLabel, $tone])
<div class="v4-bar av3-tone-{{ $tone }}"><span>{{ $statusLabel }}</span><strong>{{ number_format($metrics[$statusKey], 0, ',', '.') }}</strong><div aria-hidden="true"><span style="width: {{ round($metrics[$statusKey] / $metrics['total'] * 100, 2) }}%"></span></div></div>
@endforeach
<p class="av3-muted">Status disetujui sebelum penyelesaian: {{ max(0, $metrics['total'] - $metrics['submitted'] - $metrics['in_review'] - $metrics['revision_required'] - $metrics['completed'] - $metrics['rejected']) }}.</p>
</div></section>
@endif

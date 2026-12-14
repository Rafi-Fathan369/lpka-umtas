<section class="av3-panel" aria-labelledby="admin-priorities-heading">
    <div class="av3-section-title"><div><p class="av3-eyebrow">Prioritas operasional</p><h2 id="admin-priorities-heading">Perlu Tindakan</h2></div><span class="av3-muted">Sesuai kewenangan akun Anda</span></div>
    <div class="av3-priorities">
        @can('reviewAny', \App\Models\Submission::class)
            <a href="{{ route('workflow.queue') }}"><span class="av3-priority-icon av3-tone-amber"><flux:icon.inbox-stack class="size-5" /></span><div><strong>{{ $metrics['queue'] }} pengajuan menunggu pemeriksaan Anda</strong><p>Antrean sesuai tahap dan otorisasi workflow.</p></div><flux:icon.arrow-right class="size-4" /></a>
        @endcan
        @if($adminOverview['configuration'] !== null)
            <a href="{{ route('services.index', ['readiness' => 'configuration']) }}"><span class="av3-priority-icon av3-tone-violet"><flux:icon.adjustments-horizontal class="size-5" /></span><div><strong>{{ $adminOverview['configuration'] }} layanan perlu konfigurasi</strong><p>Layanan aktif yang belum lolos pemeriksaan kesiapan sistem.</p></div><flux:icon.arrow-right class="size-4" /></a>
        @endif
        @if($adminOverview['tasks'] !== null)
            <a href="{{ route('internal-tasks.index') }}"><span class="av3-priority-icon av3-tone-teal"><flux:icon.clipboard-document-list class="size-5" /></span><div><strong>{{ $adminOverview['tasks'] }} tugas memerlukan tindak lanjut Anda</strong><p>Penyiapan, revisi, penyerahan fisik atau penyelesaian tugas.</p></div><flux:icon.arrow-right class="size-4" /></a>
        @endif
    </div>
</section>

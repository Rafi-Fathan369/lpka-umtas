@php($analysis = $analysis ?? false)
<section class="ai-workspace" data-ai-workspace aria-label="{{ $analysis ? 'Analisis statistik prestasi' : 'Tanya jawab Asisten LPKA' }}">
    <div class="ai-workspace-intro"><x-sidebar-icon name="comment" class="size-6"/><div><h2>{{ $analysis ? 'Mari membaca capaian prestasi.' : 'Apa yang ingin Anda ketahui?' }}</h2><p>{{ $analysis ? 'Analisis memakai filter yang sudah diterapkan dan hak akses Anda. Ubah filter pada statistik untuk mengganti cakupan.' : 'Gunakan pertanyaan yang lengkap. Setiap pertanyaan dicari berdasarkan sumber publik yang tersedia.' }}</p></div></div>
    @if($analysis)
        <div class="ai-analysis-context">
            <a href="{{ route('achievements.index', array_merge($filters, ['tab' => 'analytics'])) }}">Lihat statistik sesuai filter</a>
            @isset($totals)<dl><div><dt>Tercatat</dt><dd>{{ $totals['total'] }}</dd></div><div><dt>Terverifikasi</dt><dd>{{ $totals['verified'] }}</dd></div><div><dt>Belum verifikasi</dt><dd>{{ $totals['pending'] }}</dd></div></dl>@endisset
        </div>
    @endif
    <div class="ai-examples" aria-label="Contoh pertanyaan">
        @foreach($analysis ? ['Ringkas capaian sesuai filter.', 'Bagaimana tren prestasi yang tercatat?', 'Jelaskan perbandingan prestasi antar prodi.'] : ['Bagaimana cara mengajukan layanan?', 'Bagaimana mengirim revisi dokumen?', 'Layanan apa yang sesuai untuk kebutuhan saya?'] as $example)<button type="button" data-ai-example hidden>{{ $example }}</button>@endforeach
    </div>
    <div class="ai-transcript" data-ai-transcript aria-live="polite" aria-relevant="additions">@isset($result)<article class="ai-message ai-message-answer">@include('ai.result')</article>@endisset</div>
    @include('ai.prompt')
    <p class="ai-feedback" data-ai-feedback role="status"></p>
    <div class="ai-workspace-footer"><p>Jawaban AI dapat keliru. Periksa tautan sumber dan konfirmasikan keputusan resmi kepada LPKA.</p><button type="button" data-ai-reset hidden>Bersihkan jawaban</button></div>
</section>

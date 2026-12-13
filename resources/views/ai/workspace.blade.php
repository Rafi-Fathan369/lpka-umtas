@php($analysis = $analysis ?? false)
<section class="ai-workspace" data-ai-workspace @isset($result) data-has-messages @endisset aria-label="{{ $analysis ? 'Analisis statistik prestasi' : 'Tanya jawab Asisten LPKA' }}">
    <div class="ai-workspace-intro"><x-sidebar-icon name="comment" class="size-6"/><div><h2>{{ $analysis ? 'Mari membaca capaian prestasi.' : 'Ada yang ingin ditanyakan?' }}</h2><p>{{ $analysis ? 'Analisis memakai filter yang sudah diterapkan dan hak akses Anda. Ubah filter pada statistik untuk mengganti cakupan.' : 'Saya Asisten LPKA UMTAS. Tanyakan layanan, pengajuan, prestasi, kegiatan kemahasiswaan, atau informasi LPKA UMTAS.' }}</p></div></div>
    @if($analysis)
        <div class="ai-analysis-context">
            <a href="{{ route('achievements.index', array_merge($filters, ['tab' => 'analytics'])) }}">Lihat statistik sesuai filter</a>
            @isset($totals)<dl><div><dt>Tercatat</dt><dd>{{ $totals['total'] }}</dd></div><div><dt>Terverifikasi</dt><dd>{{ $totals['verified'] }}</dd></div><div><dt>Belum verifikasi</dt><dd>{{ $totals['pending'] }}</dd></div></dl>@endisset
        </div>
    @endif
    <div class="ai-examples" aria-label="Contoh pertanyaan">
        @foreach($analysis ? ['Ringkas capaian sesuai filter.', 'Bagaimana tren prestasi yang tercatat?', 'Jelaskan perbandingan prestasi antar prodi.'] : ['Bagaimana cara mengajukan layanan?', 'Bagaimana mengirim revisi dokumen?', 'Apa saja layanan LPKA UMTAS?'] as $example)<button type="button" data-ai-example hidden>{{ $example }}</button>@endforeach
    </div>
    <div class="ai-transcript" data-ai-transcript aria-live="polite" aria-relevant="additions" role="log" aria-label="Percakapan dengan asisten">@isset($result)<article class="ai-message ai-message-answer">@include('ai.result')</article>@endisset</div>
    @include('ai.prompt')
    <p class="ai-feedback" data-ai-feedback role="status"></p>
    <div class="ai-workspace-footer"><p>Jawaban AI dapat keliru. Periksa sumber untuk informasi resmi LPKA.</p><button type="button" data-ai-reset hidden>Percakapan baru</button></div>
</section>

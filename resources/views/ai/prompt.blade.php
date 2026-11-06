<form method="POST" action="{{ $answerRoute }}" class="ai-question-form" data-ai-form>@csrf
    @if($analysis ?? false)
        <input type="hidden" name="feature" value="achievement_analysis">
        @foreach($filters as $key => $value)@if($value !== null && !in_array($key, ['question', 'feature', 'page'], true))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
    @else
        <label for="ai-feature">Jenis bantuan</label><select id="ai-feature" name="feature"><option value="faq">Informasi dan FAQ</option><option value="recommendation">Rekomendasi layanan</option></select>
    @endif
    <label for="ai-question">Pertanyaan atau kebutuhan</label>
    <div class="ai-compose"><textarea id="ai-question" name="question" required maxlength="{{ \App\Services\Ai\AiLimits::get('prompt_chars', 1000, 2000) }}" rows="2" placeholder="Tulis pertanyaan Anda…" aria-describedby="ai-question-help"></textarea><button type="submit" data-ai-submit aria-label="Kirim pertanyaan"><x-sidebar-icon name="send" class="size-4"/><span>Tanyakan</span></button></div>
    <p id="ai-question-help">Jangan masukkan NIM, alamat, API key, atau isi dokumen pribadi. Pertanyaan dan jawaban tidak disimpan sebagai riwayat percakapan di aplikasi.</p>
</form>

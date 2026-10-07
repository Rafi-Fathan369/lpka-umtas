<form method="POST" action="{{ $answerRoute }}" class="mt-5 max-w-2xl space-y-4">@csrf
    <label class="block text-sm">Jenis bantuan<select name="feature" class="mt-2 block w-full rounded-md border border-zinc-300 bg-white p-2 dark:bg-zinc-800"><option value="faq">Informasi dan FAQ</option><option value="recommendation">Rekomendasi layanan</option></select></label>
    <label class="block text-sm">Pertanyaan atau kebutuhan<textarea name="question" required maxlength="1000" rows="3" class="mt-2 block w-full rounded-md border border-zinc-300 bg-white p-2 dark:bg-zinc-800"></textarea></label>
    <p class="text-xs text-zinc-500">Jangan masukkan NIM, alamat, identitas, atau isi dokumen pribadi. Rekomendasi merujuk layanan yang tersedia; pengajuan tetap mengikuti alur layanan.</p>
    <button type="submit" class="rounded-md border border-zinc-400 px-4 py-2 text-sm font-medium">Cari bantuan</button>
</form>

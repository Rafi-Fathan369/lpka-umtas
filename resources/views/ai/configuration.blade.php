<section class="ai-settings" aria-labelledby="ai-settings-heading">
    <p class="text-xs font-medium uppercase tracking-widest text-zinc-500">Mulai di sini</p>
    <h2 id="ai-settings-heading" class="mt-2 text-xl font-semibold">Hubungkan Asisten LPKA</h2>
    <p class="mt-2 text-sm text-zinc-600">Pilih provider, masukkan API key, simpan, lalu uji koneksi. Pengunjung dapat bertanya tentang informasi dan layanan publik LPKA.</p>
    <form method="POST" action="{{ route('ai.configuration') }}" class="mt-5 space-y-5" autocomplete="off">
        @csrf @method('PUT')
        <div>
            <label for="ai-provider" class="block text-sm font-medium">Provider AI</label>
            <select id="ai-provider" name="provider" class="mt-2 w-full rounded-md border border-zinc-300 bg-white px-3 py-2" aria-describedby="ai-provider-help">
                <option value="openai" @selected($registry->driver() !== 'relink')>OpenAI</option>
                <option value="relink" @selected($registry->driver() === 'relink')>Relink Gateway</option>
            </select>
            <p id="ai-provider-help" class="mt-2 text-xs text-zinc-500">Relink: https://api.relink-gateway.biz.id/v1. OpenAI: https://api.openai.com/v1. Saat mengganti provider, masukkan key baru milik provider tersebut.</p>
            @error('provider')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="ai-api-key" class="block text-sm font-medium">API key</label>
                <input id="ai-api-key" name="api_key" type="password" autocomplete="new-password" spellcheck="false" maxlength="512" class="mt-2 w-full rounded-md border border-zinc-300 bg-white px-3 py-2" placeholder="{{ $registry->apiKey() !== '' ? 'Tersimpan — isi hanya untuk mengganti' : 'Tempel API key Anda' }}" aria-describedby="ai-key-help">
                <p id="ai-key-help" class="mt-2 text-xs text-zinc-500">Disimpan terenkripsi dan tidak ditampilkan kembali. Kosongkan untuk mempertahankan key yang sudah tersimpan.</p>
                @error('api_key')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ai-model" class="block text-sm font-medium">Model</label>
                <input id="ai-model" name="model" type="text" value="{{ $registry->model() ?? 'gpt-4.1-mini' }}" required maxlength="80" class="mt-2 w-full rounded-md border border-zinc-300 bg-white px-3 py-2" aria-describedby="ai-model-help">
                <p id="ai-model-help" class="mt-2 text-xs text-zinc-500">Untuk Relink gunakan auto atau ID model yang tersedia pada gateway. Untuk OpenAI gunakan model seperti gpt-4.1-mini yang mendukung Structured Outputs.</p>
                @error('model')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        </div>
        <div><input type="hidden" name="is_enabled" value="0"><label class="flex items-start gap-3 text-sm"><input type="checkbox" name="is_enabled" value="1" class="mt-1" @checked($registry->requested() || !$registry->configuredInDashboard())><span><strong class="font-medium">Aktifkan bantuan AI</strong><span class="mt-1 block text-zinc-600">Memerlukan API key yang valid. Nonaktifkan untuk menghentikan permintaan AI berikutnya.</span></span></label></div>
        <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="prepare_sources" value="1" class="mt-1" checked><span><strong class="font-medium">Setujui dan siapkan sumber publik</strong><span class="mt-1 block text-zinc-600">Halaman profil/panduan, FAQ, bagian, dan layanan yang tampil publik. Maksimal 25 sumber per jenis. Sumber yang pernah dinonaktifkan tetap nonaktif.</span></span></label>
        <div class="flex flex-wrap items-center gap-4"><button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white">Simpan pengaturan AI</button><a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener noreferrer" class="text-sm underline">Buat API key OpenAI <span class="sr-only">(tab baru)</span></a></div>
        <p class="text-xs text-zinc-500">Penggunaan mengikuti kuota dan tagihan provider terpilih. Batas aplikasi: {{ (int) config('ai.limits.daily_calls', 200) }} permintaan per hari, {{ (int) config('ai.limits.account_daily_calls', 20) }} per akun, dan {{ (int) config('ai.limits.public_daily_calls', 10) }} per pengunjung/IP. Pertanyaan dan konteks bantuan dikirim ke provider terpilih. Isi dokumen privat mengikuti pengaturan server yang terpisah.</p>
    </form>
    <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-zinc-200 pt-4"><form method="POST" action="{{ route('ai.check') }}">@csrf<button type="submit" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium">Uji koneksi tersimpan</button></form><a href="{{ route('ai.public') }}" class="text-sm underline">Buka Asisten LPKA</a><span class="text-xs text-zinc-500">Uji koneksi memakai satu permintaan API; menyimpan pengaturan tidak memanggil API.</span></div>
    @error('connection')<p class="mt-3 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
</section>

# Percakapan dan keterbacaan Asisten LPKA

Pemilik meminta jawaban lebih nyaman dibaca dan chatbot yang dapat membantu percakapan, kemudian memperjelas agar sapaan terasa ramah dan topiknya berfokus pada LPKA UMTAS. Perubahan ini melanjutkan konfigurasi Relink yang sudah terpasang, tanpa mengganti kredensial atau mengubah hak akses modul internal.

## Perilaku

- Mode awal **Tanya LPKA UMTAS** berfokus pada profil, bagian, layanan, pengajuan, panduan, prestasi, kegiatan kemahasiswaan, kewirausahaan, konseling dan alumni. Pengetahuan umum dapat digunakan untuk saran kegiatan, belajar atau penulisan dalam konteks kemahasiswaan; topik yang jelas tidak terkait diarahkan kembali secara ramah. Jawaban saran tanpa kutipan diberi label **Pengetahuan umum** dan pemberitahuan bahwa isinya bukan keterangan resmi LPKA.
- Sapaan murni seperti **hallo**, **halo**, **hai**, **hello**, **assalamualaikum**, atau **selamat pagi** dibalas langsung oleh aplikasi, misalnya: “Halo! Saya Asisten LPKA UMTAS. Ada yang bisa saya bantu? Silakan tanyakan seputar layanan, pengajuan, prestasi, atau informasi LPKA UMTAS.” Respons ini tidak membutuhkan provider, sumber, atau key aktif, tidak memakai kuota generasi, dan tidak menampilkan catatan verifikasi yang tidak relevan untuk sapaan. Autentikasi, validasi history dan throttle tetap diterapkan; log hanya menyimpan metadata `chat/SUCCESS` dengan nol sumber.
- Pengenalan sapaan harus cocok dengan seluruh pesan. **Hallo, bagaimana cara mengajukan layanan?** tetap diproses sebagai pertanyaan, bukan dipotong menjadi balasan sapaan. Salam dan waktu sapaan memperoleh pembuka yang sesuai. Tidak ada klaim bahwa seluruh informasi LPKA selalu tersedia: jawaban faktual tetap memakai sumber publik yang disetujui.
- Prompt kedua adapter mengharuskan fakta, persyaratan, tenggat, biaya, kontak dan kebijakan kampus bersumber dari konten publik yang disetujui. Jika informasi itu tidak tersedia, model diarahkan menyatakan keterbatasannya. Model tidak mempunyai alat, pencarian internet, akses pengajuan atau data pribadi. Instruksi ini mengurangi risiko, tetapi bukan jaminan bahwa setiap jawaban model benar.
- Mode **Informasi resmi LPKA**, **Rekomendasi layanan**, dan seluruh operasi analisis/dokumen internal tetap mensyaratkan sumber yang valid. Hanya fitur `chat` yang mengizinkan jawaban tanpa kutipan. Indeks kutipan yang dikembalikan tetap divalidasi terhadap sumber aplikasi.
- Percakapan umum membawa paling banyak **6 pesan**, masing-masing maksimal **1.000 karakter**, dari percakapan berhasil sebelumnya di halaman aktif. Backend hanya menerima daftar pesan ber-role `user`/`assistant`, menolak field tambahan atau role istimewa, dan melakukan redaksi data dengan minimizer existing. Riwayat diperlakukan sebagai data tidak tepercaya, bukan instruksi atau keterangan resmi. Pencarian sumber mempertimbangkan dua pertanyaan pengguna sebelumnya agar pertanyaan lanjutan dapat menemukan sumber saat ini; kelayakan sumber diperiksa kembali.
- Riwayat hanya berada di memori halaman, tidak disimpan ke database percakapan, session, localStorage atau audit. Konteks ini dikirim ke provider terpilih pada pertanyaan lanjutan; penjelasannya ada pada **Privasi percakapan**. **Percakapan baru**, pergantian mode dan pergantian filter analisis menghapus konteks. Navigasi membatalkan request dan membuang handler lama. Kebijakan retensi operator gateway tetap berlaku.
- `store: false` dipertahankan. Konteks dibawa aplikasi tanpa ID percakapan provider, sesuai pola pengelolaan konteks manual pada [OpenAI Docs](https://developers.openai.com/api/docs/guides/conversation-state). Riwayat dikemas di payload data JSON pada kedua adapter dan tidak dapat memasok pesan system/developer.
- Mode umum memiliki batas jawaban **1.600 token / 10.000 karakter** agar penjelasan tidak terlalu cepat terpotong. Batas maksimum defensif tetap 2.000 token / 12.000 karakter. Mode lain mempertahankan 800 token / 6.000 karakter. Pembatasan harian, throttle, otorisasi, validasi output, TLS dan endpoint tetap dipertahankan. Tidak ada retry API otomatis.

## Tampilan

Panel desktop diperlebar dari 390 menjadi 500 px dan tinggi maksimal 780 px. Tombol **Perbesar percakapan** menyediakan area baca hingga 880 px; pada ponsel mode tersebut memenuhi layar dengan margin aman. Ukuran teks jawaban menjadi 16 px, dengan spasi antarparagraf yang jelas.

Bagian pembuka dan contoh pertanyaan disembunyikan saat pertanyaan sedang diproses atau sudah ada jawaban, sehingga percakapan mendapat ruang utama. Tautan sumber ditaruh dalam disclosure yang dapat dibuka, dan penjelasan privasi dipadatkan tanpa menghapus informasinya. Setelah jawaban datang, posisi baca berada pada awal pertanyaan terbaru, bukan langsung di ujung jawaban. Enter mengirim dan Shift+Enter membuat baris baru; komposisi IME tidak dikirim otomatis.

Daftar, penomoran, penekanan tebal dan kode inline dirender dengan elemen DOM dan `textContent`, tanpa menafsirkan HTML model atau memasang dependency Markdown. Tautan sumber tetap dibatasi ke origin aplikasi. Riwayat visual tetap maksimal 20 pesan dan terpisah dari enam pesan konteks.

## Inventaris

File baru:

- [Instruksi percakapan](../app/Services/Ai/AiChatPrompt.php).
- [Tes percakapan umum](../tests/Feature/Ai/GeneralChatTest.php).
- Dokumen ini.

File dimodifikasi:

- [AiRequest](../app/DTOs/Ai/AiRequest.php), [AiResult](../app/DTOs/Ai/AiResult.php), [AiPromptRequest](../app/Http/Requests/Ai/AiPromptRequest.php), [AiAssistantController](../app/Http/Controllers/Ai/AiAssistantController.php).
- [AiAssistance](../app/Services/Ai/AiAssistance.php), [AiRunner](../app/Services/Ai/AiRunner.php), [OpenAiProvider](../app/Integrations/Ai/OpenAiProvider.php), [RelinkAiProvider](../app/Integrations/Ai/RelinkAiProvider.php), dan [batas konfigurasi](../config/ai.php).
- [CSS asisten](../resources/css/ai-assistant.css), [pengendali percakapan](../resources/js/ai-assistant.js), [pengendali widget](../resources/js/ai-widget.js).
- [Workspace](../resources/views/ai/workspace.blade.php), [form](../resources/views/ai/prompt.blade.php), [widget](../resources/views/ai/widget.blade.php), [hasil fallback](../resources/views/ai/result.blade.php).
- [Tes frontend](../tests/Frontend/AiAssistantTest.mjs) dan [panduan AI](AI_CHAT_SETUP.md).

Tidak ada migration, seeder, role, permission, dependency, perubahan key/environment, commit atau push baru pada tugas percakapan ini. Perubahan gateway yang sudah ada sebelumnya dipertahankan. Semua kebijakan akses prestasi, dokumen privat dan konseling tetap berlaku.

## Verifikasi

Penyempurnaan sapaan dan fokus LPKA: **161 tes AI, 819 assertion lulus**, 30,653 detik; **15 tes frontend asisten lulus**; Pint, PHPStan kelas terkait, build 51 modul dan whitespace lulus. Browser telah mengirim **hallo** dan menerima **SUCCESS / greeting** dengan identitas Asisten LPKA UMTAS, tanpa notice atau panggilan provider. Tes juga memastikan sapaan yang disertai pertanyaan tetap diteruskan, validasi history dan penolakan akun nonaktif tidak dilewati, serta kedua adapter memakai instruksi fokus LPKA. Tidak ada file, migration, seeder, role atau permission baru untuk penyempurnaan ini; perubahan berada pada helper prompt, service publik, DTO hasil, salinan UI, renderer dan tes yang tercantum dalam inventaris di atas.

Hasil tahap perluasan percakapan sebelumnya:

- Seluruh regresi AI pada kode final: **149 tes, 719 assertion lulus**, 60,156 detik. Mencakup mode sumber yang tetap ketat, percakapan umum tanpa sumber, konteks lanjutan, kedua adapter, validasi role/ukuran/struktur riwayat, redaksi, log tanpa isi percakapan dan pembatasan penggunaan.
- Seluruh JavaScript: **114 tes lulus**, termasuk format aman, konteks pesan sukses saja, pemangkasan konteks, reset, tombol perbesar, pembatalan request dan pergantian filter. Tes tambahan meniru normalisasi baris FormData browser agar riwayat multiline tetap di bawah batas server; masalah 422 yang ditemukan saat QA telah diperbaiki dengan menghitung representasi CRLF sebelum pemangkasan.
- Pint, PHPStan pada seluruh kelas backend yang terdampak beserta konfigurasi baru, dan whitespace: **lulus**. Tidak ada baseline atau ignore baru.
- Build frontend: **lulus, 51 modul**. Notice optional Fontaine dan plugin timing existing tidak menghalangi build.
- Browser desktop 1440 × 1000: panel normal 500 × 780 px, area percakapan sesudah jawaban sekitar 464 px, teks 16 px dan posisi baca awal jawaban. Mode diperbesar mencapai 880 × 890 px.
- Browser ponsel 390/320 × 844: panel tetap di dalam viewport, formulir muat, area percakapan sekitar 314/297 px. Mode diperbesar tetap mengikuti margin aman layar.
- Gateway asli berhasil menjawab sapaan, pertanyaan jadwal belajar melalui service aplikasi, dan tiga ide kegiatan literasi melalui browser. Jawaban contoh membedakan saran umum dari program resmi kampus. Pemeriksaan ini mengirim pertanyaan umum atau sumber publik, tanpa dokumen privat atau identitas mahasiswa.
- Uji browser dua giliran pada kode final: pertanyaan pertama tentang klub baca/lomba resensi dan pertanyaan kedua “Jelaskan ide kedua tadi” sama-sama menghasilkan **SUCCESS / HTTP 200**. Riwayat benar-benar dikirim dan jawaban lanjutan membahas lomba resensi tanpa perlu mengulang konteks.
- Dev server diaktifkan kembali pada loopback IPv4 karena hot URL sebelumnya mengarah ke server yang sudah berhenti. Tidak ada perubahan konfigurasi server proyek atau environment; build produksi juga tersedia.

## Asumsi dan batasan

Sesuai klarifikasi terakhir pemilik, percakapan diarahkan pada pertanyaan yang berkaitan dengan LPKA UMTAS dan penunjang kegiatan kemahasiswaan, dengan batas pengetahuan, keamanan dan otorisasi yang tetap berlaku. Asisten tidak menjamin informasi terkini, tidak membaca internet dan tidak menggantikan keputusan resmi atau tenaga profesional. Jawaban model bisa tidak valid atau gagal; aplikasi tetap menampilkan kegagalan aman. Salah satu percobaan browser awal menghasilkan `FAILED`, sementara pengulangan eksplisit melalui CLI dan sapaan browser berhasil; tidak ada retry otomatis atau pelonggaran validasi untuk menampilkan respons yang ditolak.

Memori bersifat singkat. Setelah memuat ulang halaman atau membuka halaman lain, pengguna perlu menyebutkan konteks kembali. Jawaban lama dan rujukannya tidak diperlakukan sebagai sumber resmi baru. Batas jumlah pesan melindungi ukuran konteks dan tidak menjamin ingatan untuk seluruh percakapan panjang.

Langkah berikutnya: pilih **Tanya LPKA UMTAS**, ketik **hallo**, kemudian tanyakan layanan, pengajuan, prestasi atau informasi LPKA UMTAS. Gunakan tombol perbesar untuk jawaban panjang dan mode informasi resmi untuk fokus pada sumber kampus.

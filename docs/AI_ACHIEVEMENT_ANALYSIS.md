# Asisten Analisis Prestasi

Tanggal: 5 November 2026. Pemilik menyetujui penambahan analisis prestasi melalui chatbot internal setelah konfigurasi dan widget informasi publik selesai. Implementasi mempertahankan modul prestasi, aturan hak akses, perhitungan statistik, poin dan leaderboard existing.

## Penggunaan

1. Buka **Prestasi Mandiri → Dashboard Statistik** (`/dashboard/prestasi?tab=analytics`). Mahasiswa menggunakan tab **Ringkasan Prestasi Saya** pada modul yang sama.
2. Pilih filter tahun ajaran, tahun kegiatan, status, prodi atau klasifikasi yang diperlukan, lalu klik **Terapkan**.
3. Klik tombol mengambang **Analisis AI** di kanan bawah. Panel menampilkan angka acuan aplikasi: tercatat, terverifikasi, dan belum diverifikasi.
4. Tanyakan “Ringkas capaian sesuai filter”, “Bagaimana tren prestasi yang tercatat?”, “Bandingkan prestasi antar prodi”, atau “Berapa prestasi nasional dan internasional yang terverifikasi?”.
5. Untuk mengganti cakupan, terapkan filter baru pada statistik. Panel menghapus konteks/jawaban sebelumnya, membatalkan request yang masih menunggu di browser, dan memuat form untuk filter baru. Memuat form tidak memanggil provider AI. Pertanyaan berikutnya memakai filter terbaru; teks pertanyaan tidak mengganti filter.

Asisten memakai API key, model, pembatasan harian dan koneksi OpenAI yang sama dengan Pengelolaan AI. Tidak diperlukan key tambahan, knowledge-source indexing, embeddings, atau worker antrean. Jika JavaScript tidak tersedia atau panel gagal dimuat, tautan fallback membuka `/dashboard/analisis-prestasi` dengan filter yang sama.

## Data dan hak akses

- Policy `AchievementPolicy::analyze` memerlukan hak `viewAny` existing dan Gate `useAi`. Tidak ada role atau permission database baru.
- Mahasiswa mendapat statistik dari record yang dimiliki atau terhubung ke akunnya melalui peserta. Admin, Kepala Bagian PMB dan Kepala LPKA mengikuti akses modul Prestasi yang sudah berlaku. Kepala Bagian KWI/KAL tidak memperoleh akses modul Prestasi melalui chatbot. Akun nonaktif, email belum terverifikasi, multi-role yang tidak sah, dan permission yang dicabut mengikuti penolakan existing. Tidak ada aturan akses modul lain yang diperluas.
- Backend menggunakan `AchievementQuery::statistics` dengan Form Request filter existing: tahun, tahun ajaran, status, level, kategori, peringkat, kepesertaan, prodi, tanggal, pencarian, perbaikan, arsip, dan record terhapus. Akses record terhapus tetap memerlukan policy `viewDeleted`.
- AI menerima angka agregat dan label klasifikasi/prodi: total, status verifikasi, mahasiswa unik, individu/kelompok, nasional/internasional, perbaikan, distribusi level/kategori/peringkat, tren tahun/tahun ajaran, dan prodi. Tidak ada record mentah, nama peserta, NIM, email, judul kompetisi, penyelenggara, catatan pemeriksa, URL/file bukti, atau pencarian identitas mentah dalam konteks statistik yang dikirim ke provider. Filter pencarian direpresentasikan hanya sebagai boolean bahwa pencarian diterapkan. URL sumber privat dibuat server dan dikembalikan kepada pengguna yang berwenang; adapter OpenAI tidak mengirim URL referensi tersebut.
- Pertanyaan pengguna tetap merupakan teks yang dikirim untuk generasi. Redaksi best effort menghapus identitas akun pemohon yang diketahui dan pola email/NIM/telepon existing. Ini tidak menjamin anonimisasi setiap nama bebas yang diketik pengguna; formulir tetap mengingatkan agar tidak memasukkan data pribadi.
- Statistik merupakan hasil perhitungan aplikasi, bukan query SQL dari AI. Satu prestasi kelompok dihitung sekali; NIM unik dihitung SQL tanpa dikirimkan. Penjumlahan prodi dapat melebihi total institusi jika tim melibatkan beberapa prodi. NIM unik per level juga dapat tumpang tindih. PENDING tidak diperlakukan sebagai VERIFIED; angka nasional/internasional mengikuti filter status dan distribusi level menyertakan pemisahan status.
- Setiap kelompok dikirim paling banyak 12 baris, dengan penanda `total_rows` dan `truncated`. Tren memilih paling banyak 12 periode terbaru. Konteks dipangkas lebih jauh jika diperlukan untuk memenuhi batas karakter AI existing; total tidak diganti dengan jumlah cuplikan. Periode yang tidak tersedia tidak diisi nol secara otomatis.
- Setelah generasi, akun/role/bagian dan policy diperiksa ulang. Perubahan statistik atau hubungan kepemilikan yang mengubah agregat selama generasi membatalkan penayangan jawaban lama. Request berikutnya harus memakai data terbaru.
- Endpoint publik FAQ/rekomendasi menolak `achievement_analysis`. Endpoint internal memerlukan autentikasi, email terverifikasi, otorisasi server, CSRF, throttle `ai-report`, dan response privat/no-store/noindex. Field SQL, tools, system, sources, API key, owner/user/division override ditolak. Validasi tidak menyimpan prompt ke old input.
- Log penggunaan menambah fitur `achievement_analysis`, menggunakan metadata existing tanpa isi pertanyaan, jawaban, filter pencarian atau konteks. AI tidak mengubah verifikasi, data prestasi, skor, peringkat, atau keputusan resmi.

## Inventaris

File dibuat:

- [AiAchievementContextRequest](../app/Http/Requests/Ai/AiAchievementContextRequest.php) dan [AiAchievementRequest](../app/Http/Requests/Ai/AiAchievementRequest.php).
- [AchievementAnalysis](../app/Services/Ai/AchievementAnalysis.php).
- [AchievementAiController](../app/Http/Controllers/Ai/AchievementAiController.php).
- [Fragment analisis](../resources/views/ai/achievement-panel.blade.php) dan [halaman fallback/hasil](../resources/views/ai/achievement-result.blade.php).
- [Tes backend](../tests/Feature/Ai/AchievementAnalysisTest.php).
- Dokumen ini.

File dimodifikasi:

- [AchievementPolicy](../app/Policies/AchievementPolicy.php), [AiRunner](../app/Services/Ai/AiRunner.php), dan [route AI](../routes/ai.php).
- [Halaman modul prestasi](../resources/views/achievements/index.blade.php), [widget](../resources/views/ai/widget.blade.php), [workspace](../resources/views/ai/workspace.blade.php), [form](../resources/views/ai/prompt.blade.php), dan [CSS AI](../resources/css/ai-assistant.css).
- [Pengendali widget](../resources/js/ai-widget.js), [filter prestasi](../resources/js/achievements.js), [tes widget](../tests/Frontend/AiAssistantTest.mjs), [tes interaksi prestasi](../tests/Frontend/AchievementsTest.mjs), dan [panduan konfigurasi](AI_CHAT_SETUP.md).

Tidak ada migration, seeder, permission database, role, package, atau perubahan API key/environment baru. Data development tidak diisi dengan prestasi uji. Perubahan terdahulu, termasuk Google Login dan chatbot publik, dipertahankan.

## Verifikasi dan batasan

Semua tes provider memakai fake atau HTTP fake, tanpa panggilan OpenAI berbayar. Tes database berjalan berurutan pada SQLite terisolasi.

| Pemeriksaan | Hasil |
| --- | --- |
| Regresi modul AI, seluruh tes Prestasi, dan dashboard prestasi mahasiswa | **Lulus: 228 tes, 1.532 assertion**, 64,417 detik. Perintah: `php -d memory_limit=512M vendor/bin/pest tests/Feature/Ai tests/Feature/Achievements tests/Feature/Dashboards/StudentAchievementDashboardTest.php --compact`. Suite ini mencakup 23 kasus analisis yang tersedia saat mulai dijalankan. |
| Seluruh tes analisis baru, termasuk pemeriksaan payload HTTP tambahan | **Lulus: 24 tes, 125 assertion**, 8,876 detik. Meliputi filter statistik yang sama, pembatasan mahasiswa, semua role/bagian, tamu/nonaktif, larangan tool/SQL/override, status/arsip/terhapus, kosong/nonaktif/kuota, perubahan hak akses, perubahan kepemilikan saat generasi, batas konteks dan payload OpenAI tanpa identitas/bukti. |
| Seluruh tes JavaScript | **Lulus: 109 tes.** Termasuk perubahan filter yang membatalkan fragment lama, pemuatan scope terbaru, pembaruan URL fallback, serta event setelah filter AJAX diterapkan. |
| Pint pada PHP terkait dan whitespace | Lulus; `git diff --check` lulus. |
| Build frontend | Lulus, 51 modul. Notice optional Fontaine/plugin timing existing tidak menghalangi build. |
| PHPStan proyek | Tidak lulus karena dua error existing di luar scope pada [migration sambutan](../database/migrations/2026_10_26_000001_publish_head_greeting_text.php) dan [PublicWebsiteSeeder](../database/seeders/PublicWebsiteSeeder.php): hasil `file_get_contents` dapat berupa `false` sebelum dipakai oleh `trim`. Tidak ada error pada perubahan analisis dan tidak ada baseline/ignore baru. |
| Browser | Tombol/form internal tersedia; lebar 1440, 390, dan 320 px tidak menyebabkan overflow horizontal dan form tetap berada di panel. Filter Status berhasil diterapkan melalui AJAX, dan form analisis berikutnya membawa `status=VERIFIED` yang sama. |

Data development yang diamati saat QA belum memiliki prestasi, sehingga angka acuan tampil nol dan tidak dibuat data palsu. Tidak ada key yang dimasukkan oleh agen, permintaan AI berbayar, perubahan kredensial, commit, push, atau migration pada tugas analisis ini. Seluruh suite aplikasi di luar scope terkait tidak dijalankan ulang.

Asumsi: analisis berarti penjelasan statistik existing dalam bahasa biasa sesuai hak akses. Poin individu, peringkat personal/leaderboard, lampiran bukti, diagnosis kemampuan mahasiswa, sebab-akibat dan prediksi tidak ditambahkan sebagai konteks. Model dapat keliru membaca angka; hasil tetap saran dengan tautan statistik untuk pemeriksaan. Setiap pertanyaan berdiri sendiri, tanpa memori percakapan. Tidak ada perubahan aturan bisnis atau penilaian otomatis.

Kondisi tanpa data menghasilkan pesan bahwa tidak ada prestasi sesuai filter, tanpa memanggil provider. AI nonaktif, batas kuota, sumber terlalu besar, kegagalan provider, dan perubahan akses/data memakai state aman existing. Dua error PHPStan existing pada migration/seeder sambutan berada di luar scope ini; tidak ditutup dengan baseline atau ignore.

Langkah berikutnya: gunakan data prestasi resmi, aktifkan key bila belum diisi, terapkan filter yang sesuai dan tanyakan ringkasan dari tombol **Analisis AI**. Koneksi/model OpenAI asli perlu diuji pemilik melalui konfigurasi yang sudah tersedia.

# Konfigurasi dan tanya jawab Asisten LPKA

Pembaruan percakapan: tersedia mode pertanyaan umum, konteks enam pesan terakhir, dan panel yang dapat diperbesar. Lihat [Pengalaman percakapan AI](AI_CHAT_EXPERIENCE.md) untuk perilaku, privasi, batasan dan inventaris perubahan. Catatan implementasi awal di bawah tetap disimpan sebagai riwayat.

Mulai 8 November 2026 tersedia pilihan Relink Gateway selain OpenAI. Lihat [Konfigurasi Relink Gateway](AI_RELINK_SETUP.md) untuk endpoint, model, aturan pergantian key, dan hasil uji. Bagian di bawah mendokumentasikan implementasi OpenAI awal; adapter OpenAI tetap menggunakan endpoint aslinya.

Untuk chatbot statistik di dashboard, lihat [Asisten Analisis Prestasi](AI_ACHIEVEMENT_ANALYSIS.md). Asisten internal tersebut memakai konfigurasi API yang sama dan mengikuti hak akses serta filter modul Prestasi.

Tanggal: 5 November 2026. Penambahan AI diminta langsung oleh pemilik proyek. Scope pekerjaan ini adalah konfigurasi OpenAI dari dashboard dan tanya jawab informasi publik, menggunakan modul AI existing.

## Cara mengaktifkan

1. Masuk sebagai **Super Admin**, lalu buka **Administrasi → Pengelolaan AI** (`/dashboard/ai`). Akun harus aktif, email terverifikasi, dan memiliki permission `manage-settings`.
2. Tempel **API key OpenAI**. Model awal `gpt-4.1-mini`; sesuaikan bila akun API menggunakan model lain yang mendukung Responses API dan Structured Outputs. API key dapat dibuat melalui [OpenAI Platform](https://platform.openai.com/api-keys).
3. Biarkan **Aktifkan bantuan AI** dan **Setujui dan siapkan sumber publik** tercentang, lalu **Simpan pengaturan AI**. Halaman profil/panduan, FAQ, bagian, dan layanan publik akan disetujui dan langsung diindeks, maksimal 25 per jenis. Berita dapat disetujui satu per satu melalui daftar sumber. Persiapan ini tidak memanggil OpenAI dan tidak membutuhkan worker antrean.
4. Klik **Uji koneksi tersimpan**. Ini melakukan satu permintaan API berbayar sesuai akun, memakai teks uji tetap tanpa data mahasiswa. Hasil sukses memverifikasi respons terstruktur model pada saat pengujian; hasil tidak disimpan sebagai jaminan koneksi berikutnya.
5. Klik tombol mengambang **Tanya LPKA** di kanan bawah halaman publik, atau menu **Bantuan AI** pada dashboard. Menu publik **Layanan → Asisten LPKA** juga membuka panel tanpa meninggalkan halaman. URL `/asisten` tetap tersedia dan otomatis membuka panel. Tanyakan hal yang lengkap, misalnya “Bagaimana mengirim revisi dokumen?”. Pilihan **Rekomendasi layanan** mencari layanan yang sesuai dari sumber layanan yang sudah disetujui.

Saat mengganti model atau menonaktifkan AI, kolom API key boleh dikosongkan untuk mempertahankan key tersimpan. Untuk mengganti key, masukkan key baru dan simpan. API key tidak pernah ditampilkan kembali. Menonaktifkan AI menghentikan permintaan berikutnya; proses yang sudah dikirim ke provider tidak dapat dibatalkan oleh perubahan ini.

## Konfigurasi dan keamanan

- Pengaturan dashboard memakai satu record pada `ai_configurations` dan mengesampingkan `AI_ENABLED`, `AI_PROVIDER`, `AI_MODEL`, serta `AI_API_KEY` dari environment. Selama record belum dibuat, perilaku environment existing tetap berlaku. Tidak ada rahasia environment yang diubah pada pekerjaan ini.
- API key memakai encrypted cast Laravel dan disembunyikan dari serialisasi model. Pertahankan `APP_KEY` dan simpan cadangannya secara aman: pemulihan database membutuhkan kunci enkripsi yang sama. Kegagalan dekripsi menonaktifkan akses provider, tanpa memakai key environment sebagai pengganti ciphertext yang rusak.
- Penyimpanan pengaturan memerlukan otorisasi server `manageAi`, autentikasi, verifikasi email, CSRF dan pembatasan permintaan. Perubahan diaudit melalui `AI_CONFIGURATION_CHANGED`; metadata hanya berisi boolean aktif dan atribusi administrator, tanpa key. Validasi tidak memasukkan key ke old input/session.
- Semua permintaan OpenAI berjalan di server melalui endpoint HTTPS tetap. Browser tidak menerima API key. `store: false` dan JSON Schema yang sudah ada dipertahankan, sesuai [Responses API Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs?api-mode=responses). Pengaturan retensi lain pada akun provider tetap berlaku.
- Batas penggunaan existing tetap berlaku: default 200 permintaan/hari global, 20/akun, 10/pengunjung berdasarkan IP, serta throttle per menit. Angka ini merupakan batas permintaan aplikasi, bukan batas nominal tagihan. Batas membutuhkan cache persisten yang dipakai bersama antarmesin pada deployment multi-instance. Uji koneksi ikut menghitung kuota. Tidak ada retry otomatis untuk pertanyaan gagal.
- Persetujuan sumber awal adalah pilihan eksplisit administrator di formulir. Sumber yang sebelumnya dinonaktifkan atau ditandai INTERNAL tidak diaktifkan ulang. Publikasi dan checksum diperiksa kembali pada setiap pencarian; sumber yang berubah harus diindeks ulang melalui halaman pengelolaan. Penyimpanan sumber individual dari halaman tersebut juga langsung mengindeksnya. Jalur antrean existing tetap tersedia untuk pemanggil lain.
- Tanya jawab tidak membaca submissions, komentar internal, identitas mahasiswa, atau arsip privat. Pengaturan `AI_PRIVATE_CONTENT_ENABLED` untuk operasi dokumen existing tetap terpisah dan tidak diaktifkan di sini. AI tidak mengubah pengajuan, memberi persetujuan, atau menolak pengajuan.
- Pertanyaan/jawaban tidak disimpan sebagai percakapan aplikasi, ke localStorage, atau ke audit. Riwayat yang terlihat hanya ada di halaman aktif, dibatasi 20 pesan. Pesan dirender sebagai teks; tautan sumber harus berasal dari origin aplikasi. Tombol bersihkan hanya membersihkan tampilan. Log penggunaan existing menyimpan metadata operasional, bukan isi percakapan.

## Inventaris implementasi

File baru:

- [Migration konfigurasi](../database/migrations/2026_11_05_000001_create_ai_configurations_table.php).
- [AiConfiguration](../app/Models/AiConfiguration.php).
- [SaveAiConfigurationRequest](../app/Http/Requests/Ai/SaveAiConfigurationRequest.php).
- [SaveAiConfigurationAction](../app/Actions/Ai/SaveAiConfigurationAction.php).
- [PreparePublicAiSourcesAction](../app/Actions/Ai/PreparePublicAiSourcesAction.php).
- [Form konfigurasi](../resources/views/ai/configuration.blade.php) dan [workspace tanya jawab](../resources/views/ai/workspace.blade.php).
- [Pengendali JavaScript](../resources/js/ai-assistant.js) dan [stylesheet](../resources/css/ai-assistant.css).
- [Tes konfigurasi](../tests/Feature/Ai/AiConfigurationTest.php) dan [tes interaksi JavaScript](../tests/Frontend/AiAssistantTest.mjs).
- Dokumen panduan ini.

File existing yang dimodifikasi:

- [AiRegistry](../app/Services/Ai/AiRegistry.php), [OpenAiProvider](../app/Integrations/Ai/OpenAiProvider.php), [KnowledgeCatalog](../app/Services/Ai/KnowledgeCatalog.php), [SaveKnowledgeSourceAction](../app/Actions/Ai/SaveKnowledgeSourceAction.php).
- [AiManagementController](../app/Http/Controllers/Ai/AiManagementController.php), [KnowledgeSourceRequest](../app/Http/Requests/Ai/KnowledgeSourceRequest.php), [AuditRecorder](../app/Services/Audit/AuditRecorder.php), [exception configuration](../bootstrap/app.php), dan [route AI](../routes/ai.php).
- [Halaman pengelolaan](../resources/views/ai/management.blade.php), [halaman publik](../resources/views/ai/public.blade.php), [halaman dashboard](../resources/views/ai/assistant.blade.php), [form pertanyaan](../resources/views/ai/prompt.blade.php), dan [navigasi publik](../resources/views/public/navigation.blade.php).
- [Entrypoint JavaScript](../resources/js/app.js) dan [CSS](../resources/css/app.css).

Satu migration baru menambahkan tabel konfigurasi; migration diterapkan pada database development tanpa mengubah record bisnis. Tidak ada seeder, role, permission, dependency baru, atau perubahan kredensial environment. Pengaturan belum diisi dan belum ada API key yang dipasang oleh agen. Pengujian browser terhadap fallback dapat menambah metadata penggunaan AI existing, tanpa isi pertanyaan/jawaban.

## Verifikasi

Tes API memakai HTTP fake sehingga tidak membutuhkan API key dan tidak mengirim permintaan berbayar. Tes fitur memakai database SQLite terisolasi; migrasi konfigurasi juga dijalankan pada database MySQL development.

| Pemeriksaan | Hasil |
| --- | --- |
| Suite AI, website publik utama, dan navigasi role | **Lulus: 126 tes, 722 assertion**, 25,869 detik. Perintah: `php -d memory_limit=512M vendor/bin/pest tests/Feature/Ai tests/Feature/PublicWebsite/PublicWebsiteTest.php tests/Feature/Design/RoleNavigationRefinementTest.php --compact`. |
| Tes konfigurasi baru | 13 kasus termasuk seluruh role, akses tamu, pencabutan permission, key terenkripsi, key tidak diflash, dekripsi rusak, preservasi key, rollback audit, indeks langsung dan koneksi dengan HTTP fake; tercakup pada suite 126 tes. |
| Seluruh tes JavaScript | **Lulus: 105 tes**, termasuk lima tes baru untuk keamanan rendering/tautan, pencegahan kirim ganda, kegagalan tanpa retry, reset, pembatalan saat navigasi, dan fallback tanpa JavaScript. |
| Build frontend | `npm.cmd run build` lulus: 50 modul. Notice optional Fontaine dan plugin timing existing tidak menghalangi build. |
| Pint pada seluruh PHP terkait | Lulus. |
| `git diff --check` | Lulus. |
| PHPStan seluruh proyek | Tidak lulus karena **dua error existing di luar scope AI**, tanpa error pada file AI yang diubah: pemanggilan `trim(file_get_contents(...))` tanpa menangani hasil `false` pada [migration sambutan](../database/migrations/2026_10_26_000001_publish_head_greeting_text.php) dan [PublicWebsiteSeeder](../database/seeders/PublicWebsiteSeeder.php). Kedua file tidak dimodifikasi. Tidak ada baseline/ignore baru. |
| Browser | Halaman publik dan interaksi pertanyaan diuji: contoh mengisi textarea, jawaban fallback muncul tanpa reload dan textarea kembali kosong. Halaman konfigurasi teramati dalam sesi Super Admin: input key berjenis password; pada viewport 390 px tidak ada overflow halaman. Tidak ada key yang dimasukkan atau tombol uji API asli yang ditekan oleh agen. |
| Database | Migration baru berhasil diterapkan pada MySQL development. Tidak ada record konfigurasi/key atau sumber publik baru yang dibuat oleh agen di database development. |

Seluruh suite aplikasi tidak dijalankan ulang pada tugas ini. Kegagalan tes sambutan yang ditemukan pada audit sebelumnya tetap berada di luar scope perubahan AI. Perubahan Google Login yang sudah ada sebelum tugas ini tetap dipertahankan; tidak ada commit atau push.

## Asumsi dan keterbatasan

- “AI untuk nanya-nanya” diartikan sebagai asisten informasi LPKA berdasarkan sumber publik existing, bukan chatbot umum bebas topik. Model tidak diberi akses SQL atau alat perubahan data.
- Setiap pertanyaan berdiri sendiri. Tanya jawab lanjutan harus menyebutkan konteksnya kembali; riwayat sebelumnya tidak dikirim ke provider. Tidak ada streaming, unggahan dokumen chat, pencarian web, embeddings, atau vector database baru.
- Informasi yang kosong, belum disetujui, berubah, atau tidak cocok dengan pencarian kata kunci menghasilkan pemberitahuan sumber belum tersedia, bukan jawaban karangan. Pertanyaan sapaan saja belum tentu menemukan sumber. Kualitas konten publik menentukan kualitas bantuan.
- Sumber awal dibatasi 25 per jenis untuk menjaga waktu request. Gunakan pengelolaan individual untuk sumber di luar daftar awal. Sumber yang pernah ditarik memerlukan keputusan aktivasi ulang individual. Tidak ada reindeks otomatis setelah perubahan konten.
- Key/model/kuota dan koneksi OpenAI asli belum diuji: pemilik belum memasukkan API key. Model dapat diganti lewat dashboard. Kegagalan koneksi ditampilkan secara umum tanpa memantulkan pesan provider atau kredensial.
- Form pengaturan dan otorisasinya diverifikasi melalui feature tests. Browser tanpa sesi admin diarahkan ke login; pada sesi admin yang kemudian tersedia, form juga dapat dibuka. Tidak ada kredensial development yang diisikan oleh agen.
- Perubahan Google Login yang sudah ada sebelum tugas ini dipertahankan. Temuan QA dan analisis statis existing yang di luar scope AI tidak diperbaiki dalam pekerjaan ini.

Langkah berikutnya: pemilik memasukkan key dari akun API, menyimpan persetujuan sumber, menjalankan uji koneksi, dan mencoba pertanyaan nyata sesuai layanan yang diterbitkan.

## Perubahan tampilan menjadi widget mengambang

Pada 5 November 2026 pemilik meminta bentuk seperti tombol WhatsApp mengambang. Halaman publik kini memakai tombol **Tanya LPKA** berwarna biru institusi di kanan bawah. Tombol WhatsApp tetap menuju Admin, tetapi berbentuk ikon hijau kecil di atasnya. Panel AI terbuka di atas tombol; pada layar kecil lebarnya mengikuti layar dengan margin aman. Panel tidak otomatis terbuka di halaman biasa dan tidak memanggil API saat dibuka.

Form pertanyaan dimuat hanya pada pembukaan pertama melalui `GET /asisten/panel`, dengan response `private, no-store` dan CSRF existing. Halaman publik biasa tidak memuat token/form pertanyaan tersembunyi. Penutupan dan pembukaan kembali mempertahankan pertanyaan/jawaban selama masih berada pada halaman yang sama. Tombol tutup dan Escape mengembalikan fokus ke launcher; klik di luar panel menutupnya. Tidak ada focus trap karena panel merupakan dialog nonmodal. Navigasi halaman membersihkan listener dan membatalkan pemuatan fragment/permintaan yang masih menunggu. Menutup panel saja tidak mengirim ulang atau membatalkan permintaan AI yang sudah berjalan, dan jawaban yang selesai tidak menarik fokus ke panel tersembunyi.

URL lama tetap membuka panel secara otomatis. Tanpa JavaScript, launcher menuju URL lama dengan form biasa dalam fallback `noscript`; respons POST form biasa tetap menampilkan hasil server yang di-escape. Halaman Bantuan AI di dashboard tetap tersedia seperti sebelumnya. Scope widget ini adalah website publik.

File baru pada penyesuaian widget: [widget Blade](../resources/views/ai/widget.blade.php), [fragment panel](../resources/views/ai/panel.blade.php), [pengendali widget](../resources/js/ai-widget.js), dan [tes widget](../tests/Feature/Ai/AiWidgetTest.php). File yang disesuaikan: [layout publik](../resources/views/public/layout.blade.php), [halaman asisten](../resources/views/ai/public.blade.php), [form pertanyaan](../resources/views/ai/prompt.blade.php), [CSS AI](../resources/css/ai-assistant.css), [pengendali pertanyaan](../resources/js/ai-assistant.js), [entrypoint JS](../resources/js/app.js), [controller AI](../app/Http/Controllers/Ai/AiAssistantController.php), [route AI](../routes/ai.php), [tes interaksi](../tests/Frontend/AiAssistantTest.mjs), dan dokumen ini. Tidak ada migration, seeder, permission, role, dependency, perubahan key, atau perubahan aturan bisnis baru pada penyesuaian widget.

Verifikasi widget: suite regresi AI/WhatsApp/website publik lulus **139 tes, 761 assertion**; enam tes widget baru lulus **43 assertion**. Seluruh **108 tes JavaScript lulus**, Pint file PHP terkait lulus, `git diff --check` lulus, dan build akhir berhasil dengan 51 modul. Pengujian frontend mencakup pemuatan hanya saat dibuka, pemakaian ulang form saat dibuka kembali, kegagalan dan retry, Escape, penutupan di luar panel, serta pembatalan saat navigasi. Browser memverifikasi fragment dan form tampil, dengan ukuran 1440, 390, dan 320 px tanpa overflow horizontal; posisi form berada di dalam panel. Handler Escape menutup panel dan mengembalikan fokus ke launcher. Tidak ada permintaan AI berbayar saat QA widget. Keterbatasan sumber, model, dan konteks percakapan pada bagian sebelumnya tetap berlaku. Langkah berikutnya adalah mencoba tombol **Tanya LPKA** di halaman publik dan mengisi API key melalui pengelolaan bila belum diisi.

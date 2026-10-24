# Pengaturan Leaderboard — form terpadu

Revisi 23 Oktober 2026, branch `qa/v1`. Melanjutkan modul Prestasi existing dan mempertahankan seluruh perubahan working tree sebelumnya. Tidak ada commit/push/merge, dependency, role, permission atau seeder baru. Fitur hapus/pulihkan tidak diubah.

## Pengalaman Admin

Halaman **Prestasi → Pengaturan Leaderboard** sekarang hanya memiliki satu form dan tiga bagian:

1. **Tahun Ajaran:** pilih record existing, tanggal mulai/selesai, atau buka Tambah tahun ajaran dan isi nama periode baru. Memilih periode tidak menulis database; periode menjadi pilihan aktif setelah disimpan. Nama duplikat dan tanggal bertabrakan ditolak.
2. **Poin Prestasi:** ringkasan nilai existing, tombol **Ubah Tabel Poin**, satu pilihan FULL/SPLIT dalam bahasa Indonesia, dan tanggal **Berlaku mulai**. Matriks hanya dibuka jika diperlukan; bobot tidak diubah otomatis.
3. **Tampilan Leaderboard:** **Tampilkan ke Mahasiswa** dan **Tampilkan di Website Publik**, dengan identitas mengikuti izin yang sudah tersimpan.

Hanya ada satu tombol submit utama, **SIMPAN PENGATURAN**. Tidak ada accordion pengaturan lanjutan, formulir alasan, checkbox kewenangan rutin, versi kebijakan, snapshot, generasi, atau tombol hitung ulang pada halaman ini. Riwayat teknis tetap berada di backend.

Simpan biasa langsung bekerja. Aktivasi pertama meminta satu modal yang memastikan aturan/tanggal berlaku sudah disetujui LPKA. Perubahan bobot, metode kelompok, tanggal berlaku, atau rentang periode yang memengaruhi aturan aktif membutuhkan satu konfirmasi singkat. Backend memeriksa kebutuhan konfirmasi kembali; melewati JavaScript tidak melewati persetujuan.

Tampilan memakai putih, border, navy/gold, jarak antarbagian, satu grid responsif dan tabel dengan scroll di area sendiri. Modal native mendukung Escape dan fokus keyboard; pengurangan gerak memakai aturan reduced motion existing. Kesalahan input tabel tersembunyi membuka tabel agar bisa diperbaiki.

## Akar masalah tanggal berlaku

Audit lokal read-only memverifikasi `APP_ENV=local`, MySQL loopback dan database aktual **lpka_umtas**. Tidak ada kredensial atau identitas pribadi ditulis dalam laporan.

Pada awal pekerjaan terdapat satu prestasi VERIFIED, satu peserta tertaut, `academic_year_id=1`, satu kebijakan ACTIVE dengan 32 aturan, metode FULL, `effective_on=2026-10-23`, dan belum ada snapshot skor. Ini merupakan kondisi baru setelah Admin mengaktifkan kebijakan, berbeda dari audit sebelumnya yang belum memiliki kebijakan.

Penyebab pesan **“Tanggal berlaku kebijakan poin belum tiba”** adalah perbandingan dua instant berbeda zona waktu:

- Cast `immutable_date` merepresentasikan `2026-10-23 00:00 UTC`.
- `today('Asia/Jakarta')` merepresentasikan `2026-10-23 00:00 WIB`, yaitu `2026-10-22 17:00 UTC`.
- Membandingkan instant tersebut menganggap tanggal berlaku masih lebih besar, walaupun tanggal kalender WIB sama. Akibatnya kalkulator lama melewati penulisan skor selama hari berlaku tersebut. Proyeksi publik memakai perbandingan instant yang sama.

Perbaikan memakai tanggal kalender `Y-m-d` WIB untuk readiness kebijakan. Filter SQL `whereDate` juga memakai tanggal WIB yang sama. Tanggal kebijakan dan tanggal prestasi tidak digeser.

Kebijakan yang sengaja dijadwalkan untuk masa depan tetap dapat disimpan setelah persetujuan. Skor kebijakan yang telah disetujui disiapkan sebagai snapshot privat saat save/verifikasi, tetapi query skor resmi dan proyeksi publik mengecualikannya sampai tanggal berlaku WIB. Saat tanggal tiba, skor tampil tanpa worker, permintaan aktivasi kedua atau recalc rutin. Draft tetap tidak menghasilkan skor resmi.

## Satu penyimpanan, keamanan tetap utuh

`LeaderboardSettings` mengoordinasikan mesin `AchievementSettings` existing dalam satu transaksi. Aktor aktif/terverifikasi/role dan kapabilitas diperiksa ulang melalui policy. Common scoring lock, row lock dan token keadaan mencegah write stale atau pengiriman ulang yang menciptakan versi/record ganda.

- Matriks dari periode/kebijakan existing menjadi sumber form. Tanpa kebijakan, tabel usulan existing ditampilkan tanpa dianggap sudah disetujui.
- Kebijakan ACTIVE tidak ditulis ulang. Perubahan membuat versi immutable baru melalui engine existing, setelah konfirmasi. Periode yang dipilih menunjuk aturan yang disetujui; periode lain dan skor sebelumnya dipertahankan.
- Perubahan kalender divalidasi terhadap periode lain dan seluruh prestasi tertaut, termasuk yang soft-deleted. Rentang yang mengeluarkan/memindahkan data historis ditolak. Perluasan aman dapat diterapkan dengan konfirmasi, lalu data eligible dalam rentang pilihan dihitung.
- Save menghitung eligible otomatis, termasuk skor yang terlewat sebelumnya. Save tanpa perubahan memakai snapshot yang sama secara idempotent. Penggantian kebijakan tetap mempertahankan snapshot dan keputusan verifikasi lama.
- Riwayat menyimpan kondisi sebelum/sesudah dan alasan sistem yang menjelaskan penyimpanan terpadu. Admin tidak dipaksa mengetik alasan rutin. Audit tetap wajib dan kegagalan audit menggagalkan transaksi.
- Verifikasi Admin dan PMB tetap memakai action existing. Tidak ada persetujuan kedua atau ACC Kepala LPKA baru. Soft-delete scope/query skor, private evidence, hapus/pulihkan dan pembatasan PMB tetap berlaku.
- Tidak ada cache skor/leaderboard di implementasi ini: daftar, statistik dan ranking membaca query eligible yang sama. Respons existing menggunakan private/no-store atau public no-store. Tidak ada global cache flush yang mengubah modul lain.

Pesan ringkasan yang belum bisa dihitung disederhanakan menjadi **“Poin belum dapat dihitung. Periksa periode dan aturan poin.”** Admin mendapat tautan **Perbaiki**; penjelasan rinci diagnosis backend tetap tersedia untuk pengujian dan detail record.

## Publikasi dan privasi

Migrasi additive **2026_10_23_000003_add_achievement_public_visibility.php** menambah boolean `public_publication` pada tahun ajaran. Tidak ada tabel baru, migrasi lama yang diedit atau data prestasi yang dihapus.

Kolom memakai default true untuk mempertahankan perilaku proyeksi publik existing yang sebelumnya tidak memiliki switch, terpisah dari izin mahasiswa. Form terpadu secara eksplisit menggunakan default **false untuk periode baru**. Tahun ajaran existing mempertahankan keadaan publik sebelumnya; Admin sekarang dapat mematikannya melalui checkbox.

Ketika publikasi publik dimatikan, homepage, bagian PMB, anchor, statistik dan payload ranking periode tersebut disembunyikan. URL periode tersembunyi tidak membuka data. Daftar pilihan publik hanya berisi periode yang diizinkan. Mengaktifkan publik tidak otomatis membuka leaderboard sesama mahasiswa, dan sebaliknya.

Izin identitas NAME/ALIAS yang telah disetujui tidak ditulis ulang oleh form sederhana. Periode baru memakai alias. Tidak ada field untuk mengaktifkan nama publik tanpa consent atau mengubah identitas melalui payload tambahan; NIM, email, bukti dan catatan privat tidak diproyeksikan.

## Migrasi, backup dan data lokal

Backup R6 sebelum migrasi sudah terverifikasi:

`C:/Users/lenovo/.codex/backups/lpka-simple-leaderboard-20261023/lpka-20261023T002258Z-499ce75256d4`

SQL **197.081 byte**, SHA-256 `2b29aafb106bec96f893b43fea8a9d97674dc23c63e7d499d7f9580b3a3a01df`, **77 tabel / 6 domain storage / 27 file**. Tidak ditemukan worker queue/scheduler PHP aktif ketika backup dibuat. Helper, backup dan output tes berada di luar Git.

Migrasi berhasil pada **batch 33**. Setelah migrasi, hash seluruh kolom lama di 72 tabel bisnis/master identik; hanya schema tahun ajaran dan satu row migrasi ditambahkan. Audit historis dan inventori 27 file tetap utuh. Tetap ada 1 prestasi, 8 user, 6 layanan, 8 persyaratan, 12 workflow step, 4 role, 18 permission dan 1 Super Admin aktif terverifikasi.

Pemulihan data poin yang terlewat dilakukan setelah regresi lulus, hanya pada periode aktif dengan kebijakan ACTIVE, bukti aktivasi historis, 32 aturan, tanggal berlaku WIB yang telah tiba dan periode terbuka. Tidak mengaktifkan draft, mengubah tanggal/bobot, membuat fixture, mengubah approval atau menghapus data. Perbaikan otomatis diatribusikan sebagai proses sistem, bukan klik Admin yang dibuat-buat.

Hasil perbaikan lokal final: **1 snapshot eligible ditambahkan, total 500 perseratus = 5 poin**, untuk Peserta tingkat Kota sesuai aturan existing. Satu mahasiswa masuk ranking. Kebijakan yang telah disetujui, tanggal berlaku **23 Oktober 2026**, 32 bobot, periode, identitas, verifikasi dan soft-delete metadata tidak berubah. Eloquent memperbarui `updated_at` record ketika assignment periode dikonfirmasi; pembandingan terhadap dump terverifikasi membuktikan itulah satu-satunya kolom prestasi yang berubah. Tidak ada perubahan isi/keputusan historis.

Pemeriksaan final sesudah tes/build/perbaikan: **69 tabel bisnis/master identik**, prefix semua skor/riwayat lama identik, dengan tepat **1 skor dan 1 riwayat perbaikan sistem baru**; audit historis utuh dan **27 file identik**. Akun, layanan, workflow, role dan permission tetap pada jumlah di atas. Kebijakan dan seluruh bobotnya cocok dengan hash backup. HTTP homepage aktual mengembalikan **200**, menampilkan **5,00** pada proyeksi publik yang memang sudah diizinkan, dan menggunakan `Cache-Control: no-store, private`. Pemeriksaan HTTP ini bukan QA browser visual.

Restore mengikuti prosedur R6 dengan ID generasi di atas, destination root tersebut dan **database restore baru yang terisolasi**. Backup mendahului kolom publikasi baru; migrasikan additive pada hasil restore setelah rehearsal yang sesuai. Tidak ada restore/reset working DB dalam pekerjaan ini.

## Berkas

Ditambah:

- `app/Services/Achievements/LeaderboardSettings.php`.
- `database/migrations/2026_10_23_000003_add_achievement_public_visibility.php`.
- `resources/js/leaderboard-settings.js`.
- `tests/Feature/Achievements/LeaderboardSettingsTest.php`.
- `tests/Frontend/LeaderboardSettingsTest.mjs`.
- Dokumen ini.

Disesuaikan: controller/request/route pengaturan Prestasi, model tahun ajaran, `AchievementSettings`, `AchievementScoring`, `AchievementLeaderboard`, CSS/JS Prestasi, index/settings/score-notice, serta gating partial Prestasi publik dan anchor PMB. Tes pengaturan lama disesuaikan pada pengalaman baru; assertion hapus/pulihkan dan keamanan tetap diuji. Dua dokumen sebelumnya diberi tautan handoff, tanpa menimpa bukti historisnya.

## Verifikasi final

Tes baru mencakup tanggal berlaku pada 00:10 WIB sebelum tengah malam UTC, Admin/PMB, persetujuan awal, save tanpa alasan, backfill/idempotence, perubahan poin/versi lama, tanggal masa depan, transisi waktu tanpa worker, publikasi independen, alias dan direct URL, validasi kalender/duplikasi, perluasan aman, tahun historis, stale token, role denial, rollback audit dan satu form tanpa istilah teknis. Enam tes JS menguji persetujuan sekali, save biasa, pembatalan, reset persetujuan setelah edit, tabel dan navigasi tahun.

| Pemeriksaan | Hasil final |
| --- | --- |
| Full Laravel SQLite | **Lulus: 1.386 tes, 10.200 assertion, 0 gagal, 389,403 detik.** Termasuk 17 kasus baru pengaturan dan seluruh regresi hapus/pulihkan. |
| MySQL terisolasi | **Lulus: 396 tes, 3.588 assertion, 0 gagal, 263,986 detik.** Prestasi, PublicWebsite, dashboard/desain, AccountWorkspace dan backup. |
| JavaScript | Lulus: 77 tes, 0 gagal/skip. |
| Pint | Lulus. |
| PHPStan | Lulus, nol error; tanpa ignore/baseline baru. |
| Production build | Lulus, exit 0, 35 modul, 8,00 detik. Notice Fontaine opsional dan statistik plugin tidak menghalangi build. |
| Route/migrasi | 253 route, nol nama duplikat; seluruh 48 migrasi Ran, migrasi baru batch 33. Route save tetap auth/verified/private/write-throttled. |
| git diff --check | Lulus setelah dokumentasi final. |

Fixture default tetap SQLite `:memory:`; MySQL memakai database terpisah `lpka_umtas_testing` dengan guard actual `SELECT DATABASE()` sebelum RefreshDatabase. Suite berjalan berurutan untuk menghindari benturan fake storage. Tidak ada migrate:fresh pada working DB.

Perintah utama: `php -d opcache.enable_cli=0 -d memory_limit=512M artisan test --compact -d memory_limit=512M`, launcher PHP/Pest MySQL guarded di luar Git, `node --test` seluruh `tests/Frontend/*.mjs`, `php vendor/bin/pint --test`, `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress`, `npm.cmd run build`, route list JSON, migration status dan `git diff --check`. Menggunakan Herd PHP 8.4; npm.cmd menjalankan build normal tanpa pembatasan shim npm.ps1 PowerShell.

Percobaan awal menemukan dua masalah yang diperbaiki: model periode baru perlu di-refresh agar nilai default revisi tersedia bagi mesin existing; parameter tombol tambah tahun bertabrakan dengan filter tahun kegiatan, sehingga diganti `new_year=1`. Validasi revisi dan filter tahun tidak dilemahkan.

Browser inventory mengembalikan `apps: []`, `browsers: []`; pemeriksaan visual interaktif masih pending. Tidak ada klaim QA perangkat atau kesiapan produksi berdasarkan automated tests saja.

## Pemeriksaan manual dan batasan

- Coba pilih/tambah tahun, buka/tutup tabel, save biasa tanpa modal, ubah bobot dan batal/terapkan satu modal, serta fokus keyboard/Escape dan input error di HP.
- Pastikan checkbox mahasiswa dan publik menampilkan/hide lokasi yang tepat, alias/nama mengikuti consent existing dan NIM tidak muncul.
- LPKA tetap menetapkan kalender akademik resminya. Rentang lokal 1 Juli–23 Oktober 2026 dipertahankan; perbaiki melalui form jika kalender resmi berbeda. Tanggal berlaku yang memang di masa depan tetap harus ditunggu atau dikoreksi secara eksplisit setelah persetujuan.
- Data tanpa tanggal/periode/aturan/identitas yang valid tidak dipaksa memperoleh poin. Periode historis tertutup dan keputusan verifikasi existing tetap dipertahankan. Tidak ada stress/load test atau mesin retensi baru.

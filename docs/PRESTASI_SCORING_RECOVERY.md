# Prestasi — Perbaikan poin, hapus/pulihkan dan pengaturan

> Antarmuka pengaturan tiga langkah/accordion di bawah merupakan baseline historis. [Pengaturan Leaderboard terpadu](LEADERBOARD_SETTINGS_SIMPLE.md) menggantinya dengan satu form/satu simpan dan memperbaiki perbandingan tanggal berlaku UTC/WIB; fitur hapus/pulihkan tetap dipertahankan.

Revisi 23 Oktober 2026 pada implementasi Prestasi existing, branch `qa/v1`. Perubahan lain yang sudah ada di working tree, termasuk penghentian Proposal/LPJ, dipertahankan. Tidak ada commit, push, merge, reset database, perubahan bobot, seeder, dependency, role atau permission baru.

## Akar penyebab berdasarkan database nyata

Pemeriksaan read-only memverifikasi `APP_ENV=local`, MySQL loopback, konfigurasi dan `SELECT DATABASE()` sama-sama menunjuk `lpka_umtas`. Tidak ada kredensial, nama/NIM peserta atau tautan sertifikat di laporan ini.

| Temuan | Bukti pada saat audit |
| --- | --- |
| Prestasi | Satu record, `VERIFIED`, revisi 1, bukan arsip dan bukan perlu perbaikan. |
| Verifikasi | Satu keputusan oleh akun ber-role `super_admin`; 23 Oktober 2026 pukul 05:07:34 WIB. PMB memakai tindakan verifikasi dan kalkulator yang sama. |
| Klasifikasi record nyata | `CITY` / `PARTICIPANT`, individu. Contoh Nasional Juara I dalam pengujian bukan klasifikasi record pengguna. |
| Tanggal | Kegiatan 6 Oktober 2026; sertifikat 16 Oktober 2026. Tanggal kegiatan diprioritaskan. |
| Tahun ajaran | Satu periode berlabel 2026/2027, 1 Juli–23 Oktober 2026, aktif dan terbuka. `policy_id=null`, generasi 0, publikasi sesama mahasiswa nonaktif. |
| Penautan periode | Tanggal kegiatan masuk periode 1, tetapi `academic_year_id` record masih null. Periode yang dibuat setelah verifikasi tidak melakukan backfill sebelumnya. |
| Kebijakan dan poin | **Tidak ada** row kebijakan, aturan bobot maupun snapshot skor. Bukan kasus bobot salah atau draft yang sudah aktif. |
| Identitas | Satu peserta, sudah tertaut ke akun; penautan anggota bukan penyebab pada record ini. |
| Cache/job | Perhitungan sinkron dalam transaksi verifikasi; leaderboard membaca SQL langsung, tanpa cache/job perhitungan. Tidak ada failed job. |

Penyebab utama adalah kebijakan belum dibuat/diaktifkan/dihubungkan. Celah implementasi memperburuknya: aktivasi lama hanya mengubah status kebijakan tanpa memproses data terverifikasi yang sudah ada; tampilan menampilkan 0/pesan umum. Periode privat membatasi leaderboard sesama mahasiswa, **tidak** menyebabkan poin pribadi hilang. Generasi 0 adalah generasi awal yang sah, bukan error.

Record nyata tersebut tidak otomatis diberi 300 poin. Dengan matriks usulan yang disetujui tanpa perubahan, `CITY/PARTICIPANT` bernilai 5 poin. Pemilik kebijakan tetap harus menyetujui aktivasi dan metode kelompok.

## Perhitungan dan diagnosis

- Verifikasi oleh satu Super Admin **atau** Kepala Bagian PMB menjalankan kalkulator dalam transaksi yang sama. Tidak memerlukan persetujuan kedua pihak, Kepala LPKA, queue worker atau hitung ulang untuk setiap verifikasi baru.
- Draft tidak menghasilkan nilai resmi. Tampilan menggunakan pesan **“Poin menunggu aktivasi kebijakan.”** dan pratinjau Admin berlabel **BUKAN NILAI RESMI**.
- Aktivasi awal dari pratinjau membutuhkan konfirmasi, alasan, revisi kebijakan, revisi periode dan persetujuan dampak. Periode tanpa kebijakan dihubungkan secara eksplisit, lalu semua data terverifikasi eligible dalam rentangnya dihitung; bukan hanya 20 baris pratinjau.
- Jika kebijakan sudah aktif lebih dahulu, pemilihan kebijakan pertama saat menyimpan periode juga mengisi poin data eligible. Konfirmasi form menerangkan dampak ini. Mengganti kebijakan periode yang sudah memiliki snapshot tetap memakai preview dan penghitungan ulang historis yang diaudit.
- Matriks 32 sel dan FULL/SPLIT existing dipertahankan. Nilai disimpan dalam integer perseratus poin; skor 0 yang memang ditetapkan kebijakan tetap merupakan skor valid.
- Query `AchievementScoring::current()` menjadi sumber bersama daftar, detail, dashboard, leaderboard internal dan proyeksi publik. Hanya snapshot revisi/generasi/kebijakan/periode yang cocok, status terverifikasi, tanpa perbaikan/arsip/penghapusan, yang berkontribusi.
- Diagnosis membedakan belum diverifikasi, arsip, terhapus, tanggal hilang, tanggal di luar periode, kebijakan belum aktif/belum berlaku, aturan bobot hilang, identitas kosong, periode tertutup dan snapshot belum tersedia. Identitas tanpa tautan akun diberi penjelasan bahwa poin tersimpan tetapi belum masuk ranking akun.
- Tidak ada hasil draft maupun NIM/file/identitas privat yang ditambahkan ke website publik. Aturan alias dan persetujuan publikasi nama/prodi existing dipertahankan.

## Cara mengaktifkan dan memperbaiki konfigurasi

1. Super Admin membuka **Prestasi → Poin & Tahun Ajaran**. Ringkasan menampilkan angka nyata dan alasan data terverifikasi belum mendapat poin.
2. Periksa **02 ATUR TAHUN AJARAN** terlebih dahulu. Rentang 1 Juli–23 Oktober 2026 diberi peringatan karena tampaknya belum mencakup ganjil dan genap. Gunakan kalender akademik resmi UMTAS; revisi ini tidak mengarang atau mengganti tanggal.
3. Rentang yang belum digunakan dapat diubah melalui **Atur**. Guard historis tetap menolak perubahan rentang yang sudah ditautkan ke prestasi, termasuk prestasi terhapus. Selesaikan koreksi kalender sebelum aktivasi awal pada database saat ini. Jika periode sudah digunakan, perlu keputusan koreksi historis tersendiri; jangan mengedit SQL untuk melewati guard.
4. Pada **01 ATUR POIN PRESTASI**, buka **Atur tabel poin**, pilih tanggal berlaku dan metode kelompok yang disetujui, lalu **Simpan draft poin**. Bobot usulan: level 1/2/3/4 × capaian 100/80/60/40/30/20/10/5. Juara Umum tetap subtype Apresiasi.
5. Buka **Tinjau & aktifkan kebijakan**, pilih draft dan periode, lalu **Lihat pratinjau dampak**. Periksa FULL/SPLIT, konfirmasi dampak dan kewenangan, isi alasan, lalu **Aktifkan kebijakan & hitung poin**.
6. Periksa daftar/detail/dashboard/leaderboard. Pada **03**, atur publikasi dan identitas secara terpisah. `student_publication` mengatur leaderboard sesama mahasiswa; proyeksi website publik existing memakai kebijakan aktif dan mode identitas publik, default alias. Mengaktifkan nama publik pertama kali membutuhkan persetujuan tersendiri.

**Tidak ada kebijakan lokal yang diaktifkan oleh pekerjaan ini.** Saat handoff, satu prestasi nyata tetap utuh dan menunggu keputusan konfigurasi LPKA. Angka poin tidak dipalsukan agar terlihat selesai.

## Hapus dan pulihkan yang aman

Super Admin dan Kepala Bagian yang benar-benar tertaut ke divisi **PMB aktif**, dengan akun terverifikasi dan kapabilitas existing, dapat bertindak sendiri. Mahasiswa, kepala KWI/KAL, Kepala LPKA monitoring, akun nonaktif/tidak terverifikasi atau mixed role tidak mendapat hak ini.

- Tabel dan detail menyediakan ikon **Hapus Prestasi**. Dialog menampilkan kompetisi, peserta, status terakhir dan konsekuensi poin, dengan **Batal** / **Ya, Hapus Prestasi**. Alasan wajib untuk data terverifikasi.
- Tindakan memakai common scoring lock, fresh actor dan row lock, validasi konfirmasi/revisi, serta transaksi. `deleted_at`, `deleted_by`, `deletion_reason` disimpan. Status/identitas/keputusan verifikasi dipertahankan; seluruh kelompok merupakan satu record.
- Global soft-delete scope mengecualikan row dari daftar/statistik aktif. Query skor SQL juga secara eksplisit mengecualikan `deleted_at`. Tidak ada cache yang harus menunggu invalidasi.
- Filter **Prestasi Terhapus** hanya untuk Admin/PMB: status terakhir, pelaku dan waktu penghapusan, detail, file privat terotorisasi dan **Pulihkan Prestasi** tersedia. Mahasiswa dan monitoring head tidak dapat membuka detail/file terhapus lewat ID lama.
- Pemulihan membutuhkan konfirmasi, alasan dan revisi terbaru. Entri kembali aktif, status terakhir dipertahankan, dan eligibility dihitung dengan periode/kebijakan/generasi saat ini. Revisi baru mencegah penggunaan ulang skor stale secara membabi buta. Tanggal yang tidak valid, kebijakan tidak aktif atau perbaikan tertunda tetap tidak menghasilkan poin.
- Pemulihan historis adalah tindakan eksplisit yang diaudit dan dapat menghitung periode tertutup. Membuka arsip biasa tetap mengikuti mekanisme arsip existing; penghapusan memiliki tindakan terpisah.
- History menyimpan snapshot sebelum/sesudah. Audit terdaftar `ACHIEVEMENT_DELETED` dan `ACHIEVEMENT_RECOVERED`; metadata audit tidak memuat NIM, nama, alasan atau bukti. Alasan/snapshot tersedia pada history privat yang terotorisasi.
- File tidak dihapus, ditimpa atau disalin. Tidak ada purge/retention scheduler baru atau masa retensi yang diasumsikan. Ordinary model delete/force-delete/update tetap ditolak; action terotorisasi memakai internal query. Direct SQL oleh operator database berada di luar guard Eloquent.

Tidak ada record nyata yang dihapus/dipulihkan selama implementasi. Semua operasi tersebut diuji dengan fixture pada database terisolasi.

## UI dan berkas

Pengaturan memiliki tepat tiga kartu utama vertikal, bernomor 01–03, border/padding/jarak jelas, status dan form panjang dalam disclosure. **Pengaturan Lanjutan** tertutup secara default berisi versi kebijakan, snapshot, riwayat dan recalc historis. Modal native mendukung Escape/focus containment; hover/kemunculan halus menghormati reduced motion. Layout pengaturan dua kolom ringkasan pada layar kecil, tabel horizontal tetap dibatasi area tabel.

Berkas baru dalam revisi ini:

- `app/Actions/Achievements/RecoverableAchievementAction.php`.
- `database/migrations/2026_10_23_000002_add_achievement_recovery_fields.php`.
- `resources/views/achievements/policy-form.blade.php`, `period-form.blade.php`, `settings-advanced.blade.php`, `score-notice.blade.php`, `removal.blade.php`.
- `tests/Feature/Achievements/AchievementRecoveryTest.php` dan dokumen ini.

Berkas existing yang disesuaikan:

- `AchievementScoring`, `AchievementSettings`, `AchievementQuery`, `AchievementController`, `AchievementIndexRequest`, `AchievementTransitionRequest`, `AchievementPolicy`, model `Achievement`/`AchievementFile`, `TransitionAchievementAction`, dan `routes/achievements.php`.
- `DashboardController`: meneruskan ringkasan diagnosis yang terotorisasi ke partial Prestasi.
- `UserRetention`: mempertahankan atribusi `deleted_by`; `AuditRecorder`: registrasi dua event penghapusan/pemulihan.
- View Prestasi index/results/show/points/dashboard/leaderboard/settings, CSS/JS Prestasi; dua partial publik Prestasi hanya untuk pesan kebijakan tertunda.
- `AchievementPointsTest`: menyesuaikan ekspektasi backfill awal yang memang diminta, guard historis tetap diuji. `AchievementsTest.mjs`: perilaku dialog buka/batal tanpa pengiriman. Dua dokumen Prestasi sebelumnya mendapat tautan ke revisi ini; hasil verifikasi historisnya tetap disimpan.

Migrasi additive hanya menambah tiga kolom nullable pada `achievements`, FK pelaku penghapusan restrictive dan indeks penghapusan/status. Migrasi lama tidak diedit; tidak ada seeder/permission/dependency baru.

## Backup dan preservasi

Backup R6 terverifikasi sebelum migrasi:

`C:/Users/lenovo/.codex/backups/lpka-scoring-recovery-20261023/lpka-20261022T233607Z-891f21ee597d`

SQL **188.285 byte**, SHA-256 `4022c050f41edfb691a11a2e9122ab4e087301b548f500ae0f6ca8c26c228db4`, **77 tabel, 6 domain storage**. Pemeriksaan worker tidak menemukan queue/scheduler PHP aktif. Backup dan helper/log pengujian berada di luar Git; tidak ada `.env` atau kredensial di source.

Migrasi lokal berhasil pada **batch 32**. Hash kolom lama dan jumlah row pada **72 tabel bisnis/master** sama, prefix audit/migrasi lama sama, seluruh inventori **27 file** sama; hanya skema `achievements` dan satu row migrasi ditambahkan. Tetap ada 1 prestasi, 8 user, 1 Super Admin aktif terverifikasi, 6 layanan, 8 persyaratan, 12 workflow step, 4 role dan 18 permission. Cache/session diperlakukan sebagai runtime, bukan data bisnis.

Untuk recovery, ikuti prosedur R6 `lpka:backup-restore-check` dengan ID generasi di atas dan **database restore baru yang terisolasi**, destination root backup ini pada konfigurasi proses. Jangan restore ke working DB secara coba-coba. Backup mendahului migrasi baru, sehingga schema hasil restore perlu dimigrasikan additive setelah rehearsal dan keputusan operator. Tidak ada restore working DB dalam pekerjaan ini.

## Verifikasi

Hasil berikut berasal dari eksekusi final setelah perbaikan. Pengujian default tetap SQLite `:memory:`; MySQL memakai guard konfigurasi dan `SELECT DATABASE() = lpka_umtas_testing` sebelum suite yang memakai RefreshDatabase. Tidak ada migrate:fresh pada working DB. Suite berjalan berurutan tanpa proses fake-storage yang bersaing; build dijalankan setelah pengujian.

Tes baru mencakup konfigurasi nyata tanpa kebijakan, draft preview/konfirmasi/backfill, Nasional Juara I/II/Juara Umum, verifikasi independen, konsistensi tampilan, diagnosis tanggal/periode, hapus pending/perbaikan/terverifikasi/arsip, Admin/PMB, penolakan role lain, private-file access, score/stat/ranking exclusion, pemulihan kelompok dengan kebijakan baru, retensi snapshot/akun/file, rollback saat audit gagal setelah perubahan, UI tiga kartu dan penyimpanan publikasi/consent.

Pemeriksaan awal terfokus: 97/98 lulus; satu fixture tanggal 2023 masih memakai tahun 2024. Fixture diperbaiki sesuai validasi existing, tanpa melonggarkan validasi atau menghapus assertion.

| Pemeriksaan final | Hasil |
| --- | --- |
| Full Laravel SQLite | **Lulus: 1.369 tes, 10.099 assertion, 0 gagal, 304,381 detik.** Termasuk 23 kasus baru pada `AchievementRecoveryTest`. |
| MySQL terisolasi | **Lulus: 379 tes, 3.487 assertion, 0 gagal, 304,098 detik.** Prestasi, seluruh PublicWebsite, dashboard, desain dashboard/homepage, AccountWorkspace dan backup. |
| JavaScript | 71 tes lulus, 0 gagal/skip. |
| Pint | Lulus. |
| PHPStan | Lulus, nol error; tidak ada ignore/baseline baru. |
| `npm.cmd run build` | Lulus, exit 0, 34 modul, 6,35 detik. Notice Fontaine opsional dan statistik plugin build tidak menghalangi build. |
| Route | 253 route, tidak ada nama duplikat; route pemulihan autentikasi/verified/private/write-throttled. Seluruh 47 migrasi berstatus Ran. |
| git diff --check | Lulus setelah dokumentasi final. |

Perintah utama: `php -d opcache.enable_cli=0 -d memory_limit=512M artisan test --compact -d memory_limit=512M`, `node --test` untuk seluruh `tests/Frontend/*.mjs`, `php vendor/bin/pint --test`, `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress`, `npm.cmd run build`, `php artisan route:list --json`, `php artisan migrate:status`, dan `git diff --check`. MySQL memakai launcher guard di luar Git dan PHP/Pest existing. Herd PHP 8.4 dipakai; npm.cmd menjalankan script build normal dengan menghindari pembatasan shim PowerShell npm.ps1.

Pemeriksaan hash database dan inventori file **diulang setelah seluruh suite dan build**: 72 tabel bisnis/master tetap identik pada seluruh kolom lama, 27 file tetap identik, audit historis utuh, dan tidak ada fixture yang masuk ke database kerja. Working tree tetap berisi perubahan terdahulu; tidak ada staging/commit/push/merge atau penghapusan file source baru dalam revisi ini.

Browser inventory CUA mengembalikan `apps: []`, `browsers: []`. Tidak ada browser yang terhubung untuk pemeriksaan visual. Render feature test tidak menggantikan QA interaktif desktop/mobile.

## Batasan dan pemeriksaan manual

- LPKA harus menetapkan rentang kalender akademik, tanggal berlaku, FULL/SPLIT dan aktivasi; kebijakan belum diaktifkan secara sepihak.
- Periode yang sudah dipakai tetap dilindungi dari perubahan rentang historis. Penutupan periode tetap menahan skor verifikasi baru sampai recalc eksplisit; UI menjelaskan alasannya.
- Coba tiga kartu pada HP, buka/tutup form, input error, dialog penghapusan keyboard/Escape/fokus, batal tanpa perubahan, dan filter/paginasi Prestasi Terhapus.
- Dengan akun QA terisolasi: verifikasi Admin/PMB, cek angka yang sama pada semua tampilan; hapus dari tabel/detail; cek poin/statistik/publik hilang; pulihkan dan cek history serta file lama. Jangan menghapus record pengguna untuk QA.
- Verifikasi visual alias/nama yang diizinkan, tidak ada NIM publik, dan tabel/modal tidak menyebabkan overflow halaman pada layar kecil.
- Tidak ada stress test konkurensi, purge, perubahan kebijakan institusional, atau klaim kesiapan produksi berdasarkan hasil otomatis saja.

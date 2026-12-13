# Impor awal kuesioner prestasi

Permintaan: memasukkan data kuesioner sebagai data awal yang belum lengkap dan belum diverifikasi, mencegah pengisian ulang, mempertahankan tahun kegiatan, dan menghubungkan prestasi dengan akun mahasiswa melalui NIM.

## Perilaku

- `achievements:import-survey "<berkas.xlsx>" --actor=<id-super-admin>` hanya menampilkan pratinjau. Tambahkan `--apply` untuk menyimpan.
- Akses impor dibatasi ke Super Admin melalui policy master prestasi. Seluruh perubahan database dalam satu transaksi dengan kunci mutasi prestasi yang sama dengan tindakan lain.
- Prestasi baru berstatus `PENDING`, `correction_required=true`, tidak dilaporkan, tidak memiliki verifikasi atau poin. Kekurangan pilihan memakai master khusus yang nonaktif dan tidak mempunyai klasifikasi statistik.
- Mengedit data tetap memakai formulir dan validasi prestasi yang ada. Semua pilihan yang belum diketahui harus dilengkapi sebelum disimpan; menyimpan tidak memverifikasi prestasi. Verifikasi impor yang masih perlu perbaikan ditolak server.
- Berkas asli disalin ke disk privat `submissions`. Seluruh sel sumber dan nomor baris dipertahankan di tabel asal impor, termasuk informasi yang belum dapat dipetakan. Tidak ada pengambilan berkas dari Google Drive atau pengiriman data ke provider AI.
- Tidak membuat akun, email, kata sandi, identitas anggota, penyelenggara, bidang lomba, atau kategori yang tidak tersedia.

## Duplikat dan asumsi pemetaan

1. Pengisian ulang dikenali berdasarkan himpunan NIM, nama kegiatan yang dinormalisasi, tahun kejadian, dan capaian asli. Semua baris asal dipertahankan. Untuk rentang tahun, tahun selesai digunakan dalam identitas kejadian bila tersedia. Nilai terakhir menjadi isian awal, sedangkan tingkat yang bertentangan ditandai belum diketahui.
2. Peserta berbeda pada acara yang sama dipertahankan sebagai klaim masing-masing. Data tidak cukup untuk memastikan tim atau cabang yang sama. Kemiripan judul saja tidak digunakan untuk menggabungkan klaim.
3. Hash workbook dan fingerprint klaim mencegah penambahan ulang saat workbook yang sama atau hasil ekspor lain diimpor. Klaim yang sudah ada tidak ditimpa, termasuk hasil perbaikan mahasiswa. Kecocokan dengan entri manual diperiksa secara konservatif berdasarkan NIM, nama, tahun, dan peringkat.
4. Tahun mengikuti tanggal mulai bila tersedia, kemudian tahun eksplisit, tanggal selesai, dan tahun pengisian. Jika memakai tahun pengisian, catatan menandainya sementara. Tanggal tanpa hari lengkap atau rentang lintas nama bulan dibiarkan kosong. Serial tanggal Excel menggunakan basis 1899-12-30. Tanggal asli tetap tersedia dalam catatan dan asal impor.
5. `Lokal/Regional` tidak dipaksakan menjadi Kabupaten/Kota atau Provinsi. `Juara Harapan`, `Partisipasi/Peserta Terbaik`, dan `Lainnya` tidak dipaksakan menjadi peringkat yang lebih khusus. Jumlah peserta tidak diperlakukan sebagai jumlah perguruan tinggi.
6. NIM dipertahankan lengkap, termasuk awalan dan NIM dengan panjang berbeda. NIM tidak diperbaiki dengan dugaan. Anggota dengan NIM yang tersedia dicatat; anggota yang belum punya NIM tetap tercantum dalam sumber, tanpa identitas buatan.
7. Tahun kalender berbeda dari konfigurasi tahun ajaran. Impor tidak mengubah konfigurasi kalender akademik atau kebijakan poin. Penetapan periode memakai layanan penilaian yang sudah ada dan dapat tetap kosong.

## Penautan akun mahasiswa

NIM profil saat ini dapat diisi mahasiswa sendiri; kecocokan isian itu saja tidak cukup untuk memberikan akses data orang lain. Admin mengonfirmasi NIM dengan membuat atau menyimpan akun mahasiswa melalui pengelolaan pengguna, setelah mencocokkan identitas pemilik. Pemberitahuan ditampilkan pada formulir admin.

Konfirmasi tersimpan terpisah dan hanya ditulis tindakan admin. Prestasi impor ditautkan setelah akun mahasiswa aktif, email terverifikasi, dan NIM profil cocok dengan NIM yang dikonfirmasi. Penautan dijalankan saat penyimpanan admin, login, verifikasi email, dan impor berikutnya. Mahasiswa yang mendaftar sendiri perlu konfirmasi NIM oleh admin satu kali; akun tidak dibuat dari kuesioner.

Peserta yang sudah ditautkan dapat melihat dan melengkapi prestasi impor yang masih pending. Perubahan tidak memindahkan kepemilikan, tidak dapat menghapus atau mengganti identitas peserta lain, memakai nomor revisi untuk mencegah penimpaan perubahan, serta mempertahankan histori. Mengganti NIM sendiri tidak memberi akses ke klaim NIM lain. Aturan edit prestasi biasa tetap berlaku.

Identitas peserta yang boleh diperbarui ditentukan berdasarkan tautan akun terkonfirmasi, bukan NIM profil yang dapat diubah sendiri. Penautan setelah verifikasi mempertahankan nominal, kebijakan, dan generasi poin dengan menambahkan snapshot untuk revisi penautan; snapshot lama tidak diubah, termasuk untuk periode tertutup. Konfirmasi NIM dicatat melalui audit `ACHIEVEMENT_NIM_CONFIRMED` terpisah dari penyimpanan profil.

## Berkas implementasi

Baru:

- `app/Services/Achievements/AchievementSurveyReader.php`
- `app/Services/Achievements/AchievementSurveyMapping.php`
- `app/Services/Achievements/AchievementStudentIdentity.php`
- `app/Actions/Achievements/ImportAchievementSurveyAction.php`
- `app/Console/Commands/ImportAchievementSurvey.php`
- `database/migrations/2026_11_09_000001_add_achievement_survey_imports.php`
- `tests/Feature/Achievements/AchievementSurveyImportTest.php`
- Dokumen ini.

Diubah:

- `app/Models/Achievement.php`, `app/Policies/AchievementPolicy.php`
- `app/Services/Achievements/AchievementInput.php`
- `app/Actions/Achievements/TransitionAchievementAction.php`
- `app/Actions/Users/CreateUserAccountAction.php`, `app/Actions/Users/SaveUserAccountAction.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/Audit/AuditRecorder.php`
- `resources/views/achievements/form.blade.php`, `resources/views/achievements/show.blade.php`
- `resources/views/users/create.blade.php`, `resources/views/users/edit.blade.php`

Migrasi menambahkan penanda impor serta tabel `achievement_survey_imports`, `achievement_survey_rows`, dan `achievement_student_identities`. Tidak ada seeder, permission, dependency, atau perubahan rahasia konfigurasi.

## Batasan dan tindak lanjut

Format pembaca dibatasi ke lembar pertama dan struktur kuesioner yang diberikan, maksimum 20 MB/10.000 jawaban, tanpa formula. Kelengkapan bukti, identitas, detail tim, dan kebenaran klaim tetap memerlukan pemeriksaan manusia. Satu jawaban yang memuat beberapa kegiatan belum dipisah karena pemetaan bukti dan capaian per kegiatan tidak tersedia. Lanjutkan dengan konfirmasi NIM akun dan pelengkapan data; lakukan verifikasi hanya setelah pemeriksaan.

## Hasil pelaksanaan 14 Desember 2026

Sumber: `Kuesioner Klaim Prestasi Mahasiswa Periode_ September 2025 – Agustus 2026 (Jawaban) (4).xlsx`, dibaca dari folder Downloads pemilik proyek. Isi sel sama dengan ekspor `(3)`; workbook sumber tidak diubah.

| Pemeriksaan | Hasil |
| --- | ---: |
| Jawaban sumber tersimpan beserta provenance | 61 |
| Entri prestasi baru | 58 |
| Pengisian ulang digabungkan | 3 |
| Tahun 2024 / 2025 / 2026 | 3 / 49 / 6 |
| Peserta pada entri impor | 60 |
| Entri impor pending dan perlu pelengkapan | 58 |
| Verifikasi / poin / penanda pelaporan pada impor | 0 / 0 / 0 |
| Akun peserta impor yang sudah ditautkan | 0 |
| Riwayat IMPORTED | 58 |
| Tanggal kegiatan yang masih perlu dilengkapi | 4 |

Pengisian ulang berasal dari pasangan baris 12–13, 41–43, dan 54–55. Satu identitas peserta belum dapat dipasangkan dengan nama secara pasti. NIM lebih panjang pada satu jawaban tetap dipertahankan tanpa menebak koreksi.

Salinan privat sesuai checksum berkas asli. Pratinjau setelah impor menghasilkan 0 entri baru dan 58 dilewati. Satu entri lama yang sudah soft delete tetap dipertahankan; verifikasi dan poin historisnya tidak diubah. Migrasi sudah diterapkan ke database lokal.

Validasi awal: 232 pengujian terkait prestasi, autentikasi, otorisasi fondasi, dan dashboard mahasiswa lulus. Setelah peninjauan kode, regresi perubahan NIM, capaian asli yang berbeda, poin setelah penautan pada periode terbuka/tertutup, serta audit akun ditambahkan. Pengujian impor khusus (13 kasus) dan pengelolaan akun digabungkan lulus 45/45 dengan 286 assertions. PHPStan pada berkas PHP terdampak dan Pint lulus; `git diff --check` lulus. Pengujian memakai database SQLite terisolasi, sedangkan impor dijalankan dan diperiksa pada database MySQL lokal. Pemeriksaan browser mencapai halaman login; sesi admin belum tersedia untuk pemeriksaan tampilan daftar secara langsung. Dev server aset dijalankan kembali pada port 5173.

Pemeriksaan akhir setelah seluruh perbaikan: **270/270 pengujian lulus, 1.846 assertions**, mencakup seluruh direktori Achievements, Auth, Foundation, dashboard prestasi mahasiswa, serta AdminV3 dan PremiumAdmin. PHPStan perubahan akhir lulus dengan 0 error; peninjauan ulang kode tidak menemukan penghambat.

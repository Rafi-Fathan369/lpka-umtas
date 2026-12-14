# Penghentian sistem internal Proposal dan LPJ

> Keputusan terbaru memulihkan dua metode pengajuan. Lihat [DUAL_SERVICE_METHODS.md](DUAL_SERVICE_METHODS.md); batasan penghentian di bawah menjadi catatan historis.

Tanggal: 22 Oktober 2026. Baseline: branch `qa/v1`, commit `1a2ffbe` (`Backup sebelum penghapusan sistem Proposal dan LPJ`), working tree bersih sebelum pekerjaan. Tidak ada commit, push, merge, reset database, atau migrasi pada pekerjaan ini.

## Keputusan dan batas perubahan

Pengajuan Proposal Kegiatan dan LPJ dipindahkan keluar dari workflow internal. Katalog layanan, informasi layanan, dan URL eksternal tetap dipertahankan. Identifikasi menggunakan kode `PROP`, profil `LPJ`, penanda konfigurasi/snapshot Proposal, serta hubungan LPJ historis; nama layanan bebas tidak ditebak sebagai dasar penghapusan.

Audit menemukan mesin `submissions` juga digunakan SK ORMAWA, PKM, P2MW, layanan surat, dan layanan standar lainnya. Mesin bersama tersebut, persyaratan, workflow generik, versi berkas privat, komentar, persetujuan, dan riwayat tetap ada. Karena itu navigasi pengajuan generik tetap diperlukan, dengan label **Layanan internal**. Halaman hub **Pengajuan & LPJ**, tab monitoring, konfirmasi kegiatan, anotasi PDF Proposal, dan tugas tindak lanjut khusus Proposal dihapus.

Antrean generik yang masih diperlukan layanan lain tersedia di `/dashboard/pemeriksaan-layanan` dengan policy dan pembatasan bagian yang sama. Ini menggunakan controller dan query bersama yang sudah ada. Dashboard seluruh role hanya menghitung pengajuan dari layanan yang masih beroperasi; antrean, statistik, dan riwayat generik yang masih digunakan layanan lain dipertahankan.

## Akses lama dan keamanan

- `GET /dashboard/workflow`, `/dashboard/pengajuan/proposal-lpj`, `/dashboard/workflow/tindak-lanjut`, dan viewer review lama mengarah ke katalog layanan.
- Detail/riwayat pengajuan yang teridentifikasi sebagai Proposal/LPJ lama mengarah ke katalog. Berkas tetap privat dan tidak dialihkan ke URL file publik.
- POST konfirmasi kegiatan/LPJ/review, PUT draft review/tugas tindak lanjut, dan GET sumber PDF review mengembalikan **410 Gone** setelah middleware autentikasi. Handler lama tidak dipanggil dan tidak memerlukan record lama untuk menjalankan penghentian ini.
- Endpoint bersama untuk pembuatan, pengiriman, revisi, komentar, dokumen, dan keputusan tetap diperlukan layanan lainnya. Form Request, policy, dan action menolak Proposal/LPJ di sisi server. Mengganti URL atau memanggil action pembuatan secara langsung tidak mengaktifkan kembali layanan yang dihentikan.
- Query daftar, antrean, dashboard dan pelacakan tamu mengecualikan Proposal/LPJ. Arsip administrasi operasional mempertahankan SK/persuratan dan referensi tugas internal.
- Notifikasi historis disimpan. Daftar operasional dan badge mengabaikan notifikasi pengajuan yang sudah dihentikan; notifikasi modul lain tetap tersedia. Tidak ada bulk delete notifikasi atau job.
- Tidak ada permission eksklusif Proposal/LPJ: 18 permission bersama dan empat role dipertahankan. Tidak ada seeder permission atau sinkronisasi grant.

| Route lama | Penanganan sekarang |
| --- | --- |
| `submissions.proposals` — GET `/dashboard/pengajuan/proposal-lpj` | Redirect katalog. Nama route lama dihapus. |
| `submissions.activity` — POST `/dashboard/pengajuan/{submission}/konfirmasi-kegiatan` | 410. |
| `submissions.lpj.store` — POST `/dashboard/pengajuan/{submission}/lpj` | 410. |
| `submissions.reviews.show` — GET `/dashboard/pengajuan/{submission}/review/{file}` | Redirect katalog. |
| `submissions.reviews.source` — GET `/dashboard/pengajuan/{submission}/review/{file}/pdf` | 410; tidak mengalirkan file. |
| `submissions.reviews.store` — POST `/dashboard/pengajuan/{submission}/review/{file}` | 410. |
| `submissions.reviews.draft` — PUT `/dashboard/pengajuan/{submission}/review/{file}/draft` | 410. |
| `submission-follow-ups` — GET `/dashboard/workflow/tindak-lanjut` | Redirect katalog. |
| `submission-follow-ups.update` — PUT `/dashboard/workflow/tindak-lanjut/{task}` | 410. |
| GET `/dashboard/workflow` | Redirect katalog; nama `workflow.queue` dipakai antrean layanan bersama di URL baru. |
| GET `/dashboard/layanan/profil/lpj/buat` | Redirect Manajemen Layanan; tidak membuka setup LPJ. |
| POST `/dashboard/layanan/profil/lpj` | 410; setup SK dan persuratan tetap tersedia. |

Semua adapter lama tetap memakai middleware otorisasi yang sesuai dan tidak membawa nama route duplikat. Middleware tamu/akun tidak dihapus untuk mempermudah akses ke adapter.

## Katalog dan komponen bersama

Tombol Proposal/LPJ menggunakan URL HTTPS aman yang sudah dikonfigurasi. Tanpa URL, katalog tetap menampilkan informasi dan pemberitahuan bahwa formulir eksternal belum tersedia. Tidak ada URL baru yang dikarang, form internal pengganti, atau data katalog yang diubah.

Pengaturan **Kontak WhatsApp Admin**, floating button publik, normalisasi nomor, dan encoding pesan tetap tersedia. Helper nomor yang sebelumnya berada bersama kode geometri PDF dipertahankan dalam file WhatsApp existing, beserta pengujiannya. PDF.js dan skrip penyalinan aset dihapus setelah audit memastikan pemakainya hanya viewer review Proposal yang dihentikan. Tidak ada paket lain yang dilepas.

Prestasi Mahasiswa beserta upload bukti, verifikasi, statistik dan konfigurasi yang ada tidak diubah. Autentikasi/Fortify/Google, pengguna, agenda, CMS, berita, ORMAWA, kuesioner, AI/FAQ, persuratan, penugasan internal, arsip laporan, dan desain global tetap memakai implementasi existing.

## Database, berkas, backup dan restore

Koneksi yang diperiksa: environment **local**, MySQL pada loopback, konfigurasi dan `SELECT DATABASE()` sama-sama **lpka_umtas**. Audit sebelum perubahan mencatat:

- 72 tabel; delapan pengguna; empat role; 18 permission; 32 grant role-permission.
- Enam layanan (lima aktif), delapan persyaratan dan 12 tahap workflow. Tidak ada record `PROP` atau profil `LPJ` pada database development saat audit.
- Nol pengajuan, file pengajuan, persetujuan, konfirmasi/H+7, review/anotasi, dan tindak lanjut Proposal.
- 21 pilihan master Prestasi; nol data Prestasi percobaan.
- Empat job `App\Jobs\Ai\IndexKnowledgeSource`, tidak ada job Proposal; seluruhnya dipertahankan.
- Foreign key pengajuan, dokumen, arsip, follow-up, review, anotasi dan draft diinventarisasi ke laporan lokal di luar Git.

Backup R6 baru sudah dibuat dan diverifikasi:

`C:/Users/lenovo/.codex/backups/lpka-proposal-retirement-20261022/lpka-20261022T124221Z-55bee40c959b`

Backup memuat 72 tabel dan enam domain berkas otoritatif. `database.sql` berukuran **174.556 byte**, SHA-256 **dddad50824c87d4eeb35638ad88b07d27b83f98972e73bd6a273c58cddef4d4c**. Manifest dan inventaris berkas diverifikasi oleh mekanisme R6. Backup berada di luar repository dengan perlindungan filesystem existing. Executable MySQL client dikonfigurasi hanya pada proses backup; `.env` tidak diubah.

Restore menggunakan prosedur R6 dalam dokumentasi backup existing. Untuk latihan, jalankan `lpka:backup-restore-check` terhadap ID di atas dengan `--database=lpka_restore_<nama_baru>` dan `--quiesced`, dengan destination/client yang sesuai. Perintah harus menggunakan database isolasi baru; jangan menimpa database kerja atau menyalin SQL ke database aktif secara otomatis. Pemulihan aplikasi penuh menggunakan kode baseline dan backup yang cocok.

Semua tabel, migration historis, foreign key dan berkas disimpan. Model operasional khusus Proposal dihapus, tetapi referensi retensi pengguna, audit historis, dan inventaris backup yang melindungi data lama tetap ada. Tidak ada SQL `DROP`, `TRUNCATE`, bulk `DELETE`, `migrate:fresh`, atau penghapusan storage.

Kandidat pembersihan terpisah di masa depan, **belum dijalankan**:

- `proposal_follow_ups`.
- `submission_reviews`, `submission_review_drafts`, `submission_pdf_annotations`, `submission_admin_follow_ups`.
- Kolom kebijakan/link H+7 dan routing Proposal di `service_types`; kolom snapshot/routing/review/kegiatan khusus Proposal di `submissions`.
- Nilai legacy `LPJ`/`PROPOSAL` pada enum dan arsip: definisinya tetap diperlukan untuk membaca schema/data historis.

`submissions`, `submission_files`, `submission_output_files`, `submission_approvals`, `submission_comments`, `submission_histories`, `submission_revision_requirements`, `service_workflow_steps`, `administrative_document_entries`, `submission_contact_settings`, notifikasi, audit dan disk privat **bukan** kandidat penghapusan menyeluruh; semuanya memiliki pemakai bersama.

## Pengujian

Pengujian khusus penghentian mencakup URL lama, status 410, blok pembuatan melalui HTTP/action, blok keputusan/komentar/dokumen, preservasi record/berkas, dashboard empat role, badge notifikasi, dan URL eksternal tanpa fallback internal.

Kasus lama yang hanya menguji lifecycle Proposal/H+7/anotasi dihentikan bersama fiturnya. Dalam suite campuran, coverage SK, otorisasi, filter arsip, WhatsApp, katalog, dan workflow layanan lain dipertahankan atau dipindahkan ke fixture layanan yang masih berlaku. Tidak ada skip atau baseline PHPStan baru untuk menyembunyikan regresi.

Regresi lengkap pertama lulus 1.296/1.303. Kegagalan berasal dari referensi tampilan `linked_lpj` yang tertinggal, query otorisasi arsip berulang, fixture file SK yang perlu memakai relasi pemilik, serta ekspektasi setup/intake LPJ yang sudah dihentikan. Referensi dibersihkan, pengecekan link legacy pada instance layanan dipakai ulang, fixture SK diperbaiki, dan kasus LPJ eksklusif diganti/dihentikan tanpa melemahkan coverage SK dan otorisasi. Pemeriksaan route juga menemukan prefix nama pada adapter tanpa nama; adapter dipisahkan dari group bernama dan diberikan regresi keunikan nama route.

| Pemeriksaan | Hasil |
| --- | --- |
| Suite Laravel penuh, SQLite `:memory:` | **PASS: 1.302 tes, 9.420 assertion, nol gagal, 234,566 detik.** |
| Pengujian ulang fokus setelah perbaikan fixture | **PASS: 77 tes, 554 assertion, 21,729 detik.** |
| MySQL isolasi `lpka_umtas_testing`, 17 path suite | **PASS: 496 tes, 3.424 assertion, nol gagal, 291,153 detik.** Mencakup penghentian, workflow bersama, SK, persuratan, dashboard, Prestasi, tugas internal, backup, katalog, UI terkait dan login. |
| JavaScript | **PASS: 64 tes, nol gagal/skip.** |
| PHPStan | **PASS: nol error**, tanpa ignore atau baseline tambahan. |
| Lint Pint | **PASS**. |
| HTTP lokal | **200**: beranda, layanan, berita, ORMAWA, agenda, login. Pemeriksaan respons, bukan QA visual browser. |

Sesudah suite penuh, adapter route dirapikan tanpa mengubah handler layanan aktif. Tambahan regresi keunikan nama route disertakan dalam suite MySQL dan verifikasi kompatibilitas akhir. Hasil verifikasi adapter akhir, build, dan Git dicatat di bawah.

Pemeriksaan data: **68 tabel bisnis cocok sepenuhnya dengan snapshot backup**, prefix audit cocok, seluruh **27 berkas** cocok ukuran/SHA-256, dan satu Super Admin aktif terverifikasi tetap tersedia. Dua audit backup ditambahkan terhadap kondisi sebelum backup; audit lama tidak ditulis ulang. Tidak ada data bisnis atau berkas yang dihapus.

## Batasan dan pemeriksaan manual

- Tidak ada URL Proposal/LPJ development saat audit, sehingga pengajuan eksternal kedua layanan menunggu konfigurasi URL resmi oleh administrator. Data layanan baru tidak dibuat pada pekerjaan ini.
- Data historis masih ada pada schema/backup; penghapusan permanen memerlukan pekerjaan dan persetujuan tersendiri.
- Penonaktifan ini tidak menghapus kemampuan pengajuan layanan lain. Antrean bersama masih muncul karena SK dan layanan internal lain memerlukannya.
- Inventaris CUA mengembalikan `apps: []` dan `browsers: []`; pemeriksaan interaktif browser tidak tersedia dalam sesi ini. Periksa sidebar dan dashboard empat role, katalog/tautan eksternal, layanan SK/surat, floating WhatsApp, serta layar Prestasi pada desktop dan mobile sebelum penggunaan institusional.

## Inventaris perubahan

Daftar file dihapus/diubah beserta hasil verifikasi akhir ditambahkan di bawah setelah review diff.

### File dihapus (58)

| File | Alasan |
| --- | --- |
| `app/Actions/Services/ConfigureProposalLpjAction.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Actions/Submissions/ConfirmProposalActivityAction.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Actions/Submissions/SavePdfReviewAction.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Actions/Submissions/SavePdfReviewDraftAction.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Actions/Submissions/UpdateAdminFollowUpAction.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Actions/Submissions/UploadProposalLpjAction.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Console/Commands/ConfigureProposalLpjCommand.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Controllers/Submissions/ProposalLpjController.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Controllers/Submissions/SubmissionReviewController.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Requests/Submissions/ProposalActivityRequest.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Requests/Submissions/ProposalMonitorRequest.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Requests/Submissions/SavePdfReviewDraftRequest.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Requests/Submissions/SavePdfReviewRequest.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Requests/Submissions/UpdateAdminFollowUpRequest.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Http/Requests/Submissions/UploadProposalLpjRequest.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Models/ProposalFollowUp.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Models/SubmissionAdminFollowUp.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Models/SubmissionPdfAnnotation.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Models/SubmissionReview.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Models/SubmissionReviewDraft.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/ProposalApplicant.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/ProposalLpjConfiguration.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/ProposalMonitoringQuery.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/ProposalV5.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/ReviewInput.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/SubmissionCoordination.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `app/Services/Submissions/SubmissionPdf.php` | Implementasi/model operasional eksklusif Proposal/LPJ; tabel historis disimpan. |
| `resources/css/proposal-lpj.css` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/css/submission-review.css` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/js/pdf-review.js` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/js/pdf-runtime.js` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/js/proposal-lpj.js` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/js/proposal-workspace.js` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/js/review-decision.js` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/js/review-geometry.js` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/service-master/proposal-routing-settings.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/admin-coordination-panel.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/follow-up-item.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/follow-ups.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/proposal-activity-fields.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/proposal-category-fields.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/proposal-intake.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/proposal-next-action.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/proposals/index.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/proposals/panel.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/review-decision-form.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/review.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/v5-draft-form.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/v5-show.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `resources/views/submissions/whatsapp.blade.php` | Tampilan/aset eksklusif Proposal, H+7, review PDF atau koordinasi. |
| `scripts/copy-pdf-assets.mjs` | Penyalinan aset PDF.js tidak lagi memiliki pemakai. |
| `tests/Feature/Submissions/ProposalLpjTest.php` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |
| `tests/Feature/Submissions/ProposalV5Test.php` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |
| `tests/Frontend/PdfReviewInteractionTest.mjs` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |
| `tests/Frontend/PdfRuntimeTest.mjs` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |
| `tests/Frontend/ProposalLpjTest.mjs` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |
| `tests/Frontend/ReviewDecisionTest.mjs` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |
| `tests/Frontend/ReviewGeometryTest.mjs` | Pengujian lifecycle/anotasi yang dihentikan; coverage bersama dipertahankan. |

### File existing diubah (89)

| File | Perubahan utama |
| --- | --- |
| `app/Actions/Services/SetupRevisionV2ServicesAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/AdvanceSubmissionWorkflowAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/CompleteSubmissionAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/CreateSubmissionAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/SaveDraftSubmissionMetadataAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/SaveSubmissionSettingsAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/SyncAdministrativeDocumentsAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/UploadSubmissionFileAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Actions/Submissions/VerifySubmissionAction.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Console/Commands/SetupRevisionV2ServicesCommand.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/DashboardController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/Notifications/NotificationController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/PublicWebsite/PublicWebsiteController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/ServiceMaster/OperationalServiceSetupController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/ServiceMaster/ServiceTypeController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/Submissions/GuestSubmissionController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/Submissions/SubmissionController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/Submissions/SubmissionCoordinationController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Controllers/Submissions/SubmissionWorkflowController.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/AdministrativeArchive/ArchiveIndexRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/ServiceMaster/ServiceTypeRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/ServiceMaster/SetupRevisionV2ServicesRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/Submissions/ReviewSubmissionRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/Submissions/SaveDraftSubmissionMetadataRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/Submissions/StoreSubmissionRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/Submissions/SubmissionSettingsRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Http/Requests/Submissions/VerifySubmissionRequest.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Models/AdministrativeDocumentEntry.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Models/ServiceType.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Models/Submission.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Models/SubmissionContactSetting.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Models/User.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Policies/AdministrativeDocumentEntryPolicy.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Policies/SubmissionPolicy.php` | Blok operasi Proposal/LPJ, lindungi histori, pertahankan otorisasi bersama. |
| `app/Services/AdministrativeArchive/AdministrativeArchiveQuery.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/Dashboards/DashboardQuery.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/PublicWebsite/PublicServicePresentation.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/PublicWebsite/PublicSiteQuery.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/Submissions/RequirementUploadValidator.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/Submissions/SubmissionAccessQuery.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/Submissions/SubmissionProfileRules.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `app/Services/Submissions/SubmissionWhatsApp.php` | Hapus cabang Proposal/LPJ; pertahankan jalur layanan lain dan filter akses. |
| `package-lock.json` | Lepas PDF.js/dependensi eksklusif dan skrip build PDF. |
| `package.json` | Lepas PDF.js/dependensi eksklusif dan skrip build PDF. |
| `resources/css/app.css` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/css/premium-admin.css` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/css/whatsapp-contact.css` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/js/app.js` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/js/dashboard.js` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/js/whatsapp-contact.js` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/administration/index.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/administrative-archive/index.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/components/public-division-service.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/components/public-service-card.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/dashboard.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/dashboards/premium.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/layouts/app/admin-navigation.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/layouts/app/navigation.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/layouts/app/sidebar.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/public/division.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/public/service.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/public/services.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/service-master/index.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/service-master/operational-setup.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/service-master/profile-setup.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/service-master/service-form.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/service-master/stepper.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/form.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/index.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/navigation.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/profile-fields.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/settings.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/show.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/timeline.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `resources/views/submissions/workflow-queue.blade.php` | Hilangkan akses/aset Proposal; pertahankan komponen, WhatsApp, dan desain bersama. |
| `routes/service-master.php` | Hentikan endpoint eksklusif; pertahankan route layanan lain dan landing URL lama. |
| `routes/submissions.php` | Hentikan endpoint eksklusif; pertahankan route layanan lain dan landing URL lama. |
| `tests/Feature/Design/AdminNavigationTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/Design/ManagementV4Test.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/Design/PublicPagesDesignTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/PublicWebsite/ServicePhotosTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/PublicWebsite/ServicePortalTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/RevisionV1/SubmissionProfilesTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/RevisionV2/PublicServicesTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/RevisionV2/ServiceMediaFollowupTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/RevisionV2/WorkflowAuthorityTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/ServiceMaster/ServiceCreateTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Feature/Submissions/WhatsAppContactTest.php` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |
| `tests/Frontend/WhatsAppContactTest.mjs` | Sesuaikan ekspektasi penghentian; pertahankan regresi layanan bersama. |

Dibuat: tests/Feature/Submissions/RetiredProposalTest.php (regresi penghentian) dan docs/PROPOSAL_LPJ_RETIREMENT.md (laporan ini). Tidak ada migration, seeder, atau permission baru.

Folder scripts/ yang kosong dibiarkan: penghapusannya ditolak peninjauan otomatis (blocked by policy). Tidak memengaruhi Git, build, atau fungsi aplikasi.

## Verifikasi akhir setelah perapian adapter

| Pemeriksaan akhir | Hasil |
| --- | --- |
| Kompatibilitas SQLite, `RetiredProposalTest` | **22 tes, 111 assertion, nol gagal, 7,471 detik.** |
| Kompatibilitas MySQL, suite yang sama | **22 tes, 111 assertion, nol gagal, 45,452 detik.** Target konfigurasi dan `SELECT DATABASE()` diverifikasi `lpka_umtas_testing` sebelum reset test. |
| `npm.cmd run build` | **PASS**, 34 modul, 7,33 detik. Tidak ada viewer/aset PDF.js dalam build baru. |
| `php vendor/bin/pint --test` | **PASS**. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress` | **PASS**, nol error. |
| PHP syntax | **81 file diperiksa**, nol kesalahan. Render Blade juga tercakup feature tests. |
| `php artisan route:list --json` | **251 route**, nol nama duplikat. |
| `php artisan route:cache` dengan cache tujuan TEMP terisolasi | **PASS**. Cache route aplikasi yang sedang disajikan tidak diganti. |
| Referensi class/view/aset yang dihapus | Tidak ditemukan referensi executable yang tertinggal pada `app`, `resources`, `routes`, dan `tests`. Nama tabel/kolom historis tetap dipakai untuk retensi dan blok akses. |
| Preservasi ulang setelah pengujian | **68 tabel bisnis tidak berubah**, schema tetap 72 tabel, prefix audit utuh, **27 berkas identik**, satu Super Admin aktif terverifikasi. |
| Git | Branch `qa/v1` tetap di `1a2ffbe`; **58 file dihapus, 89 file existing diubah, dua file dibuat**, tanpa staged changes. `git diff --check` lulus. Tidak ada commit/push/merge. |

Suite penuh SQLite dan suite MySQL 496 kasus di atas tetap menjadi regresi lintas modul; 22 kasus kompatibilitas terakhir memverifikasi adapter route setelah perapian terakhir. Pengujian database dijalankan berurutan dengan storage test terpisah dari database/berkas kerja. Tidak ada test fixture yang dibuat pada database development dan tidak ada seeder live yang dijalankan.

Hasil siap untuk review kode dan QA manual yang tercantum di atas. Tidak ada klaim kesiapan production berdasarkan pengujian otomatis saja.

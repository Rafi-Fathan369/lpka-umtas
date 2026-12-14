# Pemulihan layanan Internal dan Eksternal

Keputusan terbaru menggantikan pembatasan operasional dalam `PROPOSAL_LPJ_RETIREMENT.md` dan asumsi eksternal-saja pada `STUDENT_SERVICE_DETAILS.md`. Perubahan dilakukan selektif pada branch `qa/v1`, dengan working tree lama yang sudah berisi perubahan tetap dipertahankan. Tidak ada reset Git, commit, push, merge, migrasi destruktif, penghapusan data, atau pengubahan metode layanan development.

## Audit dan akar masalah

- `git log` menunjukkan baseline `1a2ffbe` (backup sebelum penghentian Proposal/LPJ), dengan workflow generik sebelumnya juga tersedia di `e7daea5`. Implementasi inti masih ada: `submissions`, versi berkas privat, approval, komentar, riwayat, notifikasi dan pemeriksaan berbasis role/divisi.
- Pembatasan penghentian menambahkan pengecualian berdasarkan kode PROP, profil LPJ, flag V5 dan hubungan LPJ pada model/policy/query. Akibatnya, data internal yang masih sah tidak dapat dibuka, direvisi, diunduh atau dihitung. Controller juga mengarahkan detail tertentu ke katalog publik.
- Detail mahasiswa hanya membaca `externalSubmissionUrl()`. Layanan yang sebenarnya INTERNAL karena itu mendapat pesan kekurangan formulir eksternal, padahal workflow dan dokumennya tersedia.
- Field metode sudah ada: `service_types.submission_method` (`INTERNAL` / `EXTERNAL_LINK`), dengan URL pada `service_types.external_url`. Snapshot `submissions.submission_method` sudah ada dan tidak boleh ditulis ulang saat metode master berubah. Tidak perlu tabel, katalog atau migration baru.
- Aktivasi sebenarnya sudah membedakan sebagian jalur pada query readiness, tetapi pesan kegagalan selalu menyebut workflow/dokumen. Validasi profil internal juga membatasi jalur eksternal, dan editor belum menunjukkan perbedaan kewajiban dengan jelas. Draft eksternal dahulu diwajibkan mempunyai URL sebelum diaktifkan.
- Audit read-only memastikan empat layanan mahasiswa tidak memiliki URL tersimpan. Tidak ada URL tersembunyi yang dapat dipulihkan dari cache/mapping. Publik dan dashboard menggunakan model/field yang sama, tanpa cache URL terpisah.

## Perubahan fungsional

### Manajemen layanan

Tambah dan Kelola menggunakan satu field existing dengan dua radio card: **Internal - Melalui Website** dan **Eksternal - Melalui Tautan**. Pilihan Eksternal memperlihatkan URL dan menyembunyikan konfigurasi workflow/profil internal; pilihan Internal memperlihatkan konfigurasi internal dan menyembunyikan URL. Nilai yang tidak relevan tidak dihapus. Perubahan pilihan kembali ke tab Informasi, termasuk ketika hash sebelumnya menunjuk Workflow.

Layanan baru tetap nonaktif. Draft eksternal boleh belum memiliki URL; aktivasi mewajibkan URL HTTPS aman. Workflow, reviewer, persyaratan unggah Laravel dan Submission tidak diperlukan untuk layanan eksternal, termasuk ketika profil yang dipertahankan adalah SK/LPJ/persuratan. URL tidak boleh memakai skrip, kredensial atau karakter kontrol. HTTPS dipertahankan dari aturan keamanan existing; tidak dilonggarkan menjadi HTTP.

Aktivasi Internal memeriksa workflow, role/urutan tahap, bagian untuk Kepala Bagian, kerahasiaan dan persyaratan profil internal yang berlaku. Kepala LPKA hanya terlibat jika tahapnya dikonfigurasi. Profil persuratan internal tetap menggunakan mekanisme klasifikasi/disposisi R5, bukan mesin approval kedua. Profil LPJ internal tetap satu PDF wajib maksimal 20 MB. Pengaturan aktif melalui editor maupun tindakan Reaktivasi memakai readiness yang sama. Error mendahulukan masalah metode yang sebenarnya.

Saat ada pengajuan internal belum selesai, editor memperingatkan bahwa perubahan metode hanya berlaku untuk pengajuan baru. Snapshot, riwayat, dokumen dan approval tidak dimigrasikan. Pengajuan/draft internal yang sudah ada melanjutkan aturan existing; pembuatan pengajuan baru ke layanan Eksternal ditolak pada HTTP dan action.

### Mahasiswa, publik dan petugas

- Dashboard Prestasi, sidebar mahasiswa serta metrik dan area existing tidak didesain ulang. Kartu layanan mempertahankan komponen foto publik, data master dan detail di layout dashboard, dengan label metode.
- Detail Internal siap menampilkan **Ajukan Sekarang** ke form Laravel existing; Internal belum lengkap menampilkan status konfigurasi internal. Detail Eksternal menampilkan **Buka Formulir** langsung ke URL tersimpan dengan `_blank` dan `noopener noreferrer`. Tanpa URL aman, informasi layanan tetap tersedia dan tombol rusak tidak ditampilkan.
- Halaman `/dashboard/layanan-lpka` mempunyai **Daftar Layanan** dan **Pengajuan Saya** (`?tab=applications`). Riwayat hanya memuat snapshot INTERNAL milik akun, dipaginasi 15 baris, dengan tanggal WIB, status, komentar APPLICANT terakhir dan aksi detail/perbaikan sesuai policy. Komentar INTERNAL tidak dimuat oleh relasi ringkasan ini.
- Form, submit, dokumen/versioning, revisi, keputusan dan notifikasi memakai controller/action/policy generik existing. Kepala Bagian tetap dibatasi `division_id`, final reviewer mengikuti konfigurasi, dan mahasiswa tidak dapat mengubah keputusan atau mengunduh berkas milik orang lain.
- Query antrean, statistik dan notifikasi kembali mengenali submission internal melalui snapshotnya, meskipun master sekarang Eksternal. Pembukaan form eksternal tidak membuat submission/status Laravel.
- LPJ selesai kembali diindeks melalui arsip privat existing tanpa menyalin bytes. Arsip Proposal/LPJ historis dapat dibaca hanya melalui policy/division/file authorization yang sama; referensi arsip tidak dapat dipindah ke berkas lain.

Metadata LPJ dan field intake terkait dipulihkan secara selektif dari commit `e7daea5`, dengan validasi PDF-nya. Model/query/policy lain diperbaiki pada kode terkini, bukan dikembalikan seluruhnya ke commit lama. Tidak ada dependensi baru. Mesin PDF annotation V5, instruksi otomatis, routing khusus V5 dan otomatisasi H+7 tidak dibuat ulang dalam pemulihan dua metode generik ini; tabel/flag/hubungan dan approval historisnya tetap disimpan. Adapter mutasi khusus lama tetap 410. Tidak ada kewajiban H+7 baru yang diterapkan ke riwayat.

## Kondisi data development

Audit menggunakan environment local, host MySQL loopback dan pemeriksaan `SELECT DATABASE() = lpka_umtas`; tidak menampilkan kredensial. Kondisi awal tujuh layanan, lima aktif, dua nonaktif, nol submission pada setiap layanan:

| Kode / layanan | Metode master | Status | URL | Workflow existing |
| --- | --- | --- | --- | --- |
| PKM | INTERNAL | Aktif | Kosong; tidak diperlukan | Admin → Kepala Bagian → Kepala LPKA |
| PREST / Pengajuan Prestasi | EXTERNAL_LINK (referensi lama) | Aktif | Tersimpan dan valid | Dua tahap lama dipertahankan; operasional tetap **Prestasi Mandiri Laravel**, verifikasi/poin/leaderboard tidak diubah |
| P2MW | INTERNAL | Aktif | Kosong; tidak diperlukan | Admin → Kepala Bagian → Kepala LPKA |
| SK_ORMAWA | INTERNAL | Aktif | Kosong; tidak diperlukan | Admin → Kepala Bagian → Kepala LPKA |
| SURAT / Surat | INTERNAL, profil STANDARD | Aktif | Kosong; tidak diperlukan | Admin |
| 123 / Proposal | INTERNAL | Nonaktif | Kosong | Belum ada |
| TRS01 / Tracer Study | INTERNAL | Nonaktif | Kosong | Belum ada |

Tidak ada konversi massal, pengaktifan Proposal/Tracer Study, pengubahan bobot/identitas Prestasi atau URL karangan. Admin menentukan metode resmi setiap layanan. Proposal dan Tracer Study memerlukan konfigurasi serta keputusan aktivasi Admin jika hendak digunakan. PREST tetap memakai pengecualian Prestasi Mandiri existing, bukan menjadi pengajuan generik atau diarahkan ke URL referensi lamanya. Model/query intake generik juga menolak flag register Prestasi walaupun metode masternya INTERNAL, sehingga perubahan pilihan katalog tidak dapat memindahkan pendataan Prestasi ke Submission.

## Cara penggunaan

1. Admin: **Manajemen Layanan → Tambah/Kelola → Informasi → Metode Pengajuan**. Untuk Eksternal isi URL resmi; untuk Internal atur persyaratan dan workflow. Simpan, lalu aktifkan setelah konfigurasi valid.
2. Mahasiswa Internal: **Layanan LPKA → Daftar Layanan → Lihat Detail → Ajukan Sekarang**, isi form/dokumen dan kirim. Lihat status/catatan melalui **Pengajuan Saya** dan unggah revisi bila diizinkan.
3. Mahasiswa Eksternal: detail layanan → **Buka Formulir**. Pengajuan diproses sistem tujuan dan tidak mendapatkan status Laravel palsu.
4. Petugas: gunakan **Layanan internal / Antrean saya** existing; hanya tahap dan divisi yang berwenang dapat diproses.

## Verifikasi dan inventaris

Pemeriksaan final 24 Oktober 2026 memakai Herd PHP 8.4, batas memori 512 MB dan database terisolasi. Suite SQLite dan MySQL dijalankan berurutan untuk mencegah perebutan fake storage. Tidak ada migration development yang diperlukan atau dijalankan.

| Pemeriksaan | Hasil final |
| --- | --- |
| Perjalanan fitur baru | PASS: 8 kasus pada `DualSubmissionMethodsTest`: empat profil eksternal tanpa workflow/unggahan Laravel, dua perjalanan internal Proposal/LPJ dengan revisi dan isolasi divisi, konversi/coexistence metode, serta pemisahan register Prestasi. |
| Pengujian ulang regresi yang terdampak | PASS: 97 tes, 859 assertion, 28,845 detik. |
| Laravel penuh, SQLite `:memory:` | **PASS: 1.472 tes, 11.465 assertion, nol gagal, 395,480 detik.** |
| MySQL terisolasi `lpka_umtas_testing` | **PASS: 347 tes, 2.843 assertion, nol gagal, 279,737 detik.** Scope: ServiceMaster, Dashboards, Submissions, ServiceChannels, SubmissionProfiles, katalog/foto layanan dan SubmissionWorkflow. Guard memeriksa environment, host loopback, nama konfigurasi dan `SELECT DATABASE()` sebelum RefreshDatabase. |
| JavaScript | PASS: 87 tes, nol gagal/skip, 2,443 detik, `node --test --test-concurrency=1`. Termasuk perubahan metode, nilai URL yang dipertahankan, inisialisasi ulang Livewire dan keyboard/hash pada tab tersembunyi. |
| `php vendor/bin/pint --test` | PASS. |
| `php -d memory_limit=512M vendor/bin/phpstan analyse --no-progress --debug` | PASS: nol error, konfigurasi/level existing, tanpa ignore/baseline baru. Analisis final serial. |
| `npm.cmd run build` | PASS: 37 modul, 12,59 detik. Notice Fontaine opsional dan plugin timing existing tidak menghalangi build. |
| Route/otorisasi | PASS: 255 route, nol nama duplikat; auth, verified, private response dan write throttles dipertahankan. |
| Preservasi development | PASS: count/hash 19 tabel bisnis/konfigurasi sama dengan snapshot awal tugas. Ketujuh layanan, konfigurasi persyaratan/workflow, pengguna, role, permission, grant dan tabel Prestasi yang diaudit tetap sama. Tidak ada data uji dimasukkan ke development. |
| Whitespace, encoding dan Git | PASS: `git diff --check`, pemeriksaan task files tanpa BOM/trailing whitespace; tidak ada staging, commit, push atau merge. |

Regresi penuh pertama lulus 1.466/1.471. Tiga ekspektasi lama menganggap LPJ selalu eksternal; ekspektasi diperbarui agar metode eksplisit menjadi sumber keputusan, sambil mempertahankan pemeriksaan URL tujuan dan larangan jalur yang salah. Dua kegagalan lainnya terkait teks persuratan existing dan key error pengaktifan arsip; pesannya dipertahankan dan model guard `is_active` tidak dilewati. Relasi ringkasan komentar juga diperbaiki pada iterasi fokus agar filter APPLICANT berada di agregasi `ofMany` yang benar. Payload fixture revisi disesuaikan dengan Form Request existing. Seluruh suite final di atas kemudian lulus; tidak ada tes di-skip/disable untuk menyembunyikan kegagalan.

Percobaan PHPStan paralel sempat gagal karena batas paging/memori Windows (`VirtualAlloc`), bukan diagnostic kode. Analisis diulang serial dengan `--debug`, tanpa melonggarkan pemeriksaan. Percobaan Node paralel juga diulang serial setelah thread gagal dibuat; seluruh 87 kasus dijalankan dan lulus.

Inventaris dibandingkan snapshot source awal: **7 file dibuat, 48 dimodifikasi, nol file dihapus oleh tugas ini**. Perubahan/deletion lama yang sudah ada pada working tree tetap dipertahankan. Tidak ada migration, seeder, dependency, role atau permission baru.

QA visual browser/device dan pengisian formulir eksternal nyata harus dilaporkan terpisah dari tes otomatis. Tidak ada pengujian yang mengisi data uji pada database development.

## Checklist QA manual

- Desktop dan mobile: kedua radio metode, label, fokus keyboard, field kondisional, tab Workflow tersembunyi untuk Eksternal, transisi saat berpindah metode dan hash lama, serta tampilan tanpa overflow.
- Akun mahasiswa: kartu/foto yang sama dengan publik, dua CTA yang benar, tab Pengajuan Saya, kembali dari form/detail ke tab riwayat, sidebar Layanan LPKA tetap aktif.
- Satu perjalanan internal dengan data QA yang disetujui institusi: unggah PDF, permintaan revisi, versi baru, pemeriksaan lintas role yang dikonfigurasi, notifikasi dan hasil akhir.
- Periksa halaman eksternal resmi setelah Admin memasukkan URL yang sebenarnya. Tidak ada klaim bahwa sistem telah menerima respons Google/Microsoft Forms.
- Pastikan catatan INTERNAL tidak terlihat oleh mahasiswa; uji file/ID pengajuan asing, bagian asing dan akun yang dinonaktifkan.

Browser automation melaporkan tidak ada apps/browsers yang tersedia; QA interaktif di atas belum dilakukan. Tes respons HTML bukan pengganti pemeriksaan perangkat.

## Inventaris file tugas ini

Dibandingkan snapshot source saat tugas dimulai, tanpa memasukkan perubahan lama working tree.

### Dibuat

- docs/DUAL_SERVICE_METHODS.md
- resources/css/service-methods.css
- resources/js/service-methods.js
- resources/views/dashboards/student-service-applications.blade.php
- resources/views/service-master/method-fields.blade.php
- tests/Feature/ServiceMaster/DualSubmissionMethodsTest.php
- tests/Frontend/ServiceMethodsTest.mjs

### Dimodifikasi

- app/Actions/Services/ChangeServiceLifecycleAction.php
- app/Actions/Submissions/SyncAdministrativeDocumentsAction.php
- app/Http/Controllers/ServiceMaster/ServiceTypeController.php
- app/Http/Controllers/StudentServiceController.php
- app/Http/Controllers/Submissions/GuestSubmissionController.php
- app/Http/Controllers/Submissions/SubmissionController.php
- app/Http/Requests/AdministrativeArchive/ArchiveIndexRequest.php
- app/Http/Requests/ServiceMaster/ServiceTypeRequest.php
- app/Http/Requests/StudentServiceIndexRequest.php
- app/Models/AdministrativeDocumentEntry.php
- app/Models/ServiceRequirement.php
- app/Models/ServiceType.php
- app/Models/Submission.php
- app/Models/User.php
- app/Policies/AdministrativeDocumentEntryPolicy.php
- app/Policies/SubmissionPolicy.php
- app/Services/AdministrativeArchive/AdministrativeArchiveQuery.php
- app/Services/PublicWebsite/PublicServicePresentation.php
- app/Services/PublicWebsite/ServiceIntakeAvailability.php
- app/Services/Submissions/RequirementUploadValidator.php
- app/Services/Submissions/SubmissionProfileRules.php
- docs/PROPOSAL_LPJ_RETIREMENT.md
- docs/STUDENT_SERVICE_DETAILS.md
- resources/css/app.css
- resources/js/app.js
- resources/js/premium-admin.js
- resources/views/administrative-archive/index.blade.php
- resources/views/components/student-service-card.blade.php
- resources/views/dashboards/student-service-catalogue.blade.php
- resources/views/dashboards/student-service-detail.blade.php
- resources/views/layouts/app/student-navigation.blade.php
- resources/views/public/service.blade.php
- resources/views/service-master/create.blade.php
- resources/views/service-master/service-form.blade.php
- resources/views/service-master/stepper.blade.php
- resources/views/submissions/create.blade.php
- resources/views/submissions/profile-fields.blade.php
- resources/views/submissions/show.blade.php
- routes/submissions.php
- tests/Feature/Dashboards/StudentServiceAccessTest.php
- tests/Feature/Dashboards/StudentServiceDetailTest.php
- tests/Feature/Dashboards/StudentServiceExternalFormTest.php
- tests/Feature/PublicWebsite/ServicePhotosTest.php
- tests/Feature/RevisionV1/ServiceChannelsTest.php
- tests/Feature/RevisionV2/PublicServicesTest.php
- tests/Feature/ServiceMaster/ServiceCreateTest.php
- tests/Feature/Submissions/RetiredProposalTest.php
- tests/Frontend/PremiumAdminTest.mjs

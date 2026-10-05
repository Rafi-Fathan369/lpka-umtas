PRD — Sistem Informasi LPKA UMTAS
Versi: 1.0
Status: Approved for MVP Planning
Platform: Web Application
Framework: Laravel 13
PHP: 8.4
Frontend: Blade + Livewire + Tailwind CSS
Database: MySQL 8+
Authentication: Laravel built-in authentication
Authorization: Spatie Laravel Permission
Organization: Lembaga Pengembangan Kemahasiswaan dan Alumni (LPKA), Universitas Muhammadiyah Tasikmalaya  
1. Ringkasan Produk
Sistem Informasi LPKA UMTAS adalah aplikasi web terintegrasi untuk mendukung kebutuhan informasi publik, pelayanan mahasiswa, verifikasi administrasi, persetujuan pengajuan, kuesioner, pengelolaan konten, portal eksternal, pelaporan, dan arsip internal LPKA.
Sistem tidak hanya berfungsi sebagai website profil, tetapi juga sebagai sistem operasional internal LPKA.
Produk dibangun secara bertahap. Fokus MVP adalah fondasi sistem, workflow pengajuan, dashboard berbasis role, website publik, kuesioner, arsip laporan internal, dan laporan sistem dasar.
Fitur Artificial Intelligence bukan bagian dari MVP, tetapi struktur data dan arsitektur harus memungkinkan integrasi AI di fase berikutnya.
2. Latar Belakang
LPKA Universitas Muhammadiyah Tasikmalaya berada di bawah koordinasi Wakil Rektor III bidang Kemahasiswaan dan AIK.
LPKA membawahi tiga bagian utama:
1. Bagian Penalaran, Minat dan Bakat
2. Bagian Kewirausahaan dan Inkubator Bisnis
3. Bagian Konseling dan Alumni
LPKA menjalankan kegiatan seperti:
- pembinaan mahasiswa;
- pengembangan minat dan bakat;
- pengelolaan organisasi mahasiswa;
- pendampingan PKM;
- pendampingan P2MW;
- pembinaan kewirausahaan;
- inkubator bisnis;
- konseling mahasiswa;
- pengelolaan alumni;
- tracer study;
- pendampingan UKM, BEM, DPM, IMM, dan organisasi mahasiswa lainnya;
- pelayanan proposal dan surat;
- monitoring kegiatan mahasiswa;
- penyimpanan laporan dan dokumen lembaga.
Sistem diperlukan agar proses tersebut lebih terstruktur, terdokumentasi, mudah dipantau, dan tidak bergantung pada proses manual.
3. Tujuan Produk
Sistem bertujuan untuk:
1. menyediakan website resmi LPKA yang informatif;
2. mempermudah mahasiswa menemukan layanan LPKA;
3. menyediakan pengajuan proposal, surat, dan layanan lain secara online;
4. menyediakan tracking status pengajuan;
5. mempermudah verifikasi administratif;
6. mempermudah Kepala Bagian melakukan review;
7. mempermudah Kepala LPKA melakukan persetujuan;
8. menyimpan histori pengajuan dan revisi;
9. menyediakan kuesioner online;
10. menyediakan portal/link cepat ke sistem eksternal;
11. menyediakan arsip laporan internal per tahun;
12. menyediakan laporan statistik berbasis data aplikasi;
13. menjaga keamanan file dan informasi internal;
14. menyediakan audit trail aktivitas penting;
15. menyiapkan fondasi untuk AI LPKA Assistant di masa depan.
4. Prinsip Produk
Sistem harus mengikuti prinsip berikut:
- modular;
- scalable;
- secure;
- role-based;
- division-aware;
- workflow-driven;
- database-driven;
- audit-friendly;
- mobile-friendly;
- easy to maintain;
- AI-ready without AI dependency.
Business logic penting tidak boleh di-hard-code jika dapat disimpan sebagai master data.
5. Role Pengguna
Sistem memiliki empat role utama.
5.1 Mahasiswa
Mahasiswa dapat:
- mengakses website publik;
- membaca berita;
- melihat informasi bagian LPKA;
- mengakses portal eksternal;
- mengunduh dokumen publik;
- membuat pengajuan;
- mengunggah dokumen;
- melihat pengajuan milik sendiri;
- melihat status pengajuan;
- melihat timeline pengajuan;
- membaca catatan yang ditujukan kepadanya;
- mengunggah revisi;
- mengisi kuesioner;
- menerima notifikasi;
- mengelola profil.
Beberapa layanan dapat mengizinkan pengajuan tanpa login.
5.2 Super Admin
Super Admin pada MVP juga berfungsi sebagai staf administrasi LPKA.
Super Admin dapat:
- mengakses seluruh dashboard administrasi;
- memverifikasi administrasi pengajuan;
- mengelola user;
- mengelola role dan permission;
- mengelola bagian;
- mengelola jenis layanan;
- mengelola persyaratan layanan;
- mengelola workflow layanan;
- mengelola berita;
- mengelola halaman publik;
- mengelola link portal;
- mengelola unduhan;
- mengelola kuesioner;
- mengelola arsip laporan;
- melihat laporan sistem;
- melihat audit log;
- mengelola pengaturan aplikasi.
5.3 Kepala Bagian
Hanya terdapat satu role:
kepala_bagian
Kepala Bagian dibedakan berdasarkan division_id.
Contoh:
- Kepala Bagian Penalaran → role kepala_bagian, division PMB
- Kepala Bagian Kewirausahaan → role kepala_bagian, division KWI
- Kepala Bagian Konseling dan Alumni → role kepala_bagian, division KAL
Kepala Bagian dapat:
- melihat dashboard bagiannya;
- melihat pengajuan yang masuk ke bagiannya;
- melakukan review;
- memberikan catatan;
- meminta revisi;
- menyetujui;
- menolak;
- meneruskan pengajuan jika workflow berikutnya membutuhkan Kepala LPKA;
- melihat laporan bagian;
- mengakses arsip laporan bagian sendiri.
Kepala Bagian tidak boleh mengakses data bagian lain kecuali memiliki permission khusus.
5.4 Kepala LPKA
Kepala LPKA dapat:
- melihat dashboard tingkat lembaga;
- melihat pengajuan seluruh bagian;
- melihat pengajuan yang menunggu persetujuan;
- menyetujui pengajuan;
- meminta revisi;
- menolak pengajuan;
- membaca catatan Kepala Bagian;
- melihat statistik seluruh bagian;
- melihat laporan sistem;
- melihat seluruh arsip laporan internal.
6. Struktur Bagian LPKA
Master bagian awal:
Kode	Nama
PMB	Penalaran, Minat dan Bakat
KWI	Kewirausahaan dan Inkubator Bisnis
KAL	Konseling dan Alumni


Bagian disimpan di database dan tidak boleh di-hard-code pada business logic.
7. Ruang Lingkup Sistem
Sistem dibagi menjadi lima domain besar:
1. Public Website
2. Student Services
3. Internal Workflow
4. Archive & Reporting
5. Future AI Layer
8. Website Publik
Website publik dapat diakses tanpa login.
8.1 Navbar Publik
Struktur navbar:
- Beranda
- Profil
- Bagian
- Layanan
- Berita
- Kuesioner
- Portal
- Unduhan
- Kontak
- Login
8.2 Beranda
Beranda minimal memiliki:
Hero
- nama LPKA;
- nama universitas;
- deskripsi singkat;
- tombol Ajukan Layanan;
- tombol Cek Status Pengajuan;
- satu foto kegiatan LPKA/mahasiswa yang relevan.
Layanan Utama
Contoh:
- Proposal Kegiatan;
- Surat Peminjaman;
- PKM;
- P2MW;
- Konseling;
- Alumni.
Tiga Bagian LPKA
- Penalaran, Minat dan Bakat;
- Kewirausahaan dan Inkubator Bisnis;
- Konseling dan Alumni.
Informasi
- berita terbaru;
- pengumuman;
- agenda;
- prestasi mahasiswa.
Portal & Akses Cepat
- SIAKAD;
- Tracer Study;
- E-Learning;
- Repository;
- Website UMTAS;
- link lain.
Statistik Publik
Hanya statistik yang aman dan relevan untuk publik.
9. Menu Profil
Dropdown Profil:
- Tentang LPKA
- Visi & Misi
- Struktur Organisasi
- Tugas & Fungsi
Struktur Organisasi
Struktur dasar:
Wakil Rektor III
→ Kepala LPKA
→ Tiga Kepala Bagian
Data pejabat dapat menyimpan:
- nama;
- foto;
- jabatan;
- bagian;
- periode jika dibutuhkan.
10. Menu Bagian
Dropdown Bagian:
10.1 Penalaran, Minat dan Bakat
Dapat berisi:
- deskripsi;
- Kepala Bagian;
- tugas dan fungsi;
- PKM;
- UKM;
- Ormawa;
- BEM;
- DPM;
- IMM;
- LDK;
- prestasi mahasiswa;
- kegiatan;
- berita terkait.
10.2 Kewirausahaan dan Inkubator Bisnis
Dapat berisi:
- deskripsi;
- Kepala Bagian;
- P2MW;
- kewirausahaan;
- inkubator bisnis;
- pendampingan usaha;
- pelatihan;
- program bisnis mahasiswa;
- berita terkait.
10.3 Konseling dan Alumni
Dapat berisi:
- deskripsi;
- Kepala Bagian;
- layanan konseling;
- alumni;
- tracer study;
- karier;
- organisasi alumni;
- kegiatan alumni;
- berita terkait.
11. Modul Layanan
Dropdown Layanan:
- Ajukan Layanan
- Cek Status
- Panduan
- FAQ
Istilah utama dalam sistem adalah Pengajuan / Submission, bukan hanya Proposal.
12. Master Jenis Layanan
Super Admin dapat mengelola jenis layanan.
Contoh:
- Proposal Kegiatan
- Proposal UKM
- PKM
- P2MW
- Surat Peminjaman
- Surat Permohonan
- Surat Rekomendasi
- Pengajuan Prestasi
- Inkubator Bisnis
- Konseling
- Layanan Alumni
- Layanan Lainnya
Setiap jenis layanan minimal memiliki:
- nama;
- kode;
- slug;
- deskripsi;
- division_id;
- allow_guest;
- is_confidential;
- is_active.
13. Persyaratan Layanan
Setiap layanan dapat memiliki persyaratan berbeda.
Contoh Proposal Kegiatan:
- Proposal — wajib
- RAB — wajib
- Surat Pengantar — wajib
- Lampiran — opsional
Setiap requirement minimal menyimpan:
- nama;
- kode dokumen;
- deskripsi;
- wajib/opsional;
- extension yang diizinkan;
- ukuran maksimal;
- urutan tampil.
Form upload mahasiswa harus mengikuti requirement dari database.
14. Workflow Layanan
Workflow pengajuan harus dapat dikonfigurasi berdasarkan jenis layanan.
Tidak semua layanan harus melewati Kepala LPKA.
Workflow tidak boleh di-hard-code di Controller.
14.1 Proposal Kegiatan
Mahasiswa
→ Super Admin
→ Kepala Bagian
→ Kepala LPKA
→ Selesai
14.2 Surat Peminjaman
Mahasiswa
→ Super Admin
→ Kepala Bagian
→ Selesai
14.3 P2MW
Mahasiswa
→ Super Admin
→ Kepala Bagian Kewirausahaan
→ Kepala LPKA
→ Selesai
14.4 Konseling
Mahasiswa
→ Bagian Konseling
→ tindak lanjut sesuai proses konseling
Data konseling harus diperlakukan sebagai data confidential.
15. Pengajuan Mahasiswa
Semua jenis pengajuan menggunakan tabel/domain umum submissions.
Jangan membuat sistem terpisah untuk proposal, PKM, P2MW, atau surat.
Pengajuan dibedakan menggunakan service_type_id.
Data inti submission:
- user atau guest;
- service type;
- division;
- tracking code;
- nomor administrasi jika ada;
- judul;
- deskripsi;
- status;
- current workflow step;
- waktu submit;
- waktu selesai.
16. Pengajuan Tanpa Login
Layanan tertentu dapat mengaktifkan allow_guest.
Data guest minimal:
- nama;
- NIM;
- program studi;
- fakultas;
- email;
- nomor WhatsApp;
- judul;
- deskripsi;
- dokumen.
Setelah submit sistem menghasilkan tracking code.
Tracking guest tidak boleh hanya menggunakan numeric ID yang mudah ditebak.
Pengecekan status guest menggunakan:
- tracking code;
- email atau NIM sebagai verifikasi tambahan.
17. Tracking Code
Setiap pengajuan memiliki tracking code.
Contoh:
LPKA-2026-A8F2D9
Tracking code berbeda dari nomor dokumen resmi.
Contoh nomor administrasi:
LPKA/PMB/PROP/2026/0012
18. Status Pengajuan
Gunakan status generik:
- DRAFT
- SUBMITTED
- IN_REVIEW
- REVISION_REQUIRED
- REVISED
- APPROVED
- REJECTED
- COMPLETED
Tahap aktif ditentukan melalui workflow step.
UI dapat menampilkan status yang lebih manusiawi, misalnya:
Sedang ditinjau Kepala Bagian Penalaran, Minat dan Bakat
19. Verifikasi Super Admin
Super Admin melakukan pemeriksaan administratif.
Super Admin dapat:
- melihat detail;
- melihat dokumen;
- memeriksa kelengkapan;
- memberikan catatan;
- meneruskan;
- meminta perbaikan administratif;
- menolak jika aturan mengizinkan.
Super Admin tidak menggantikan persetujuan Kepala Bagian/Kepala LPKA.
20. Review Kepala Bagian
Kepala Bagian hanya dapat mengakses pengajuan sesuai division_id.
Kepala Bagian dapat:
- melihat detail;
- membaca dokumen;
- memberikan komentar;
- meminta revisi;
- menyetujui;
- menolak.
Jika workflow mempunyai tahap Kepala LPKA, approval Kepala Bagian akan meneruskan pengajuan ke tahap tersebut.
21. Review Kepala LPKA
Kepala LPKA dapat:
- melihat pengajuan seluruh bagian;
- melihat histori;
- membaca catatan Kepala Bagian;
- melihat dokumen;
- meminta revisi;
- menyetujui;
- menolak.
Approval Kepala LPKA bukan proses otomatis.
22. Revision Flow
Jika revisi diminta:
1. status menjadi REVISION_REQUIRED;
2. pemohon menerima notifikasi;
3. catatan revisi dapat dibaca pemohon;
4. mahasiswa mengunggah revisi pada submission yang sama;
5. file lama tidak dihapus;
6. versi file baru menjadi current;
7. histori revisi disimpan;
8. submission kembali ke workflow yang sesuai.
Mahasiswa tidak membuat submission baru untuk revisi yang sama.
23. File Versioning
Setiap kategori dokumen mendukung versioning.
Contoh:
- Proposal v1
- Proposal v2
- Proposal v3
Metadata file minimal:
- submission;
- requirement;
- uploader;
- kategori;
- original filename;
- stored filename;
- path;
- MIME type;
- ukuran;
- version;
- is_current.
File versi lama tetap tersedia untuk pengguna internal yang berwenang.
24. Private File Storage
File berikut tidak boleh disimpan langsung pada folder public:
- submission files;
- report archives;
- dokumen internal.
Download harus melalui route/controller yang menjalankan authorization.
Validasi upload minimal:
- MIME type;
- extension;
- file size;
- kategori;
- requirement.
Stored filename menggunakan nama acak.
25. Timeline / History
Semua perubahan penting pada submission dicatat.
Contoh aksi:
- CREATED
- SUBMITTED
- ADMIN_VERIFIED
- REVISION_REQUESTED
- REVISION_UPLOADED
- APPROVED
- REJECTED
- COMPLETED
History menyimpan:
- submission;
- actor;
- action;
- from status;
- to status;
- notes;
- waktu.
History tidak boleh dapat diedit sembarangan melalui UI.
26. Comments / Catatan
Dua jenis visibility:
APPLICANT
Boleh dibaca pemohon.
Contoh:
Mohon revisi bagian RAB.

INTERNAL
Hanya pihak internal yang berwenang.
Contoh:
Perlu koordinasi dengan Kepala LPKA sebelum keputusan.

Catatan internal tidak boleh muncul di tracking publik atau dashboard mahasiswa.
27. Approval Records
Setiap keputusan approval harus disimpan terpisah dari history.
Data minimal:
- submission;
- workflow step;
- approver;
- decision;
- notes;
- decided_at.
Decision:
- approved
- revision_requested
- rejected
28. Dashboard Mahasiswa
Menu:
- Dashboard
- Pengajuan Saya
- Buat Pengajuan
- Perlu Revisi
- Kuesioner
- Notifikasi
- Profil
Widget minimal:
- Total Pengajuan
- Diproses
- Perlu Revisi
- Selesai
29. Dashboard Super Admin
Menu:
- Dashboard
- Pengajuan
- Layanan
- Website
- Berita
- Kuesioner
- Portal
- Unduhan
- Arsip
- Laporan Sistem
- Master Data
- User & Permission
- Audit Log
- Pengaturan
Pengajuan dapat memiliki submenu:
- Semua Pengajuan
- Pengajuan Baru
- Verifikasi Administrasi
- Perlu Revisi
- Selesai
30. Dashboard Kepala Bagian
Menu:
- Dashboard
- Pengajuan Masuk
- Menunggu Review
- Perlu Revisi
- Diteruskan
- Selesai
- Laporan Bagian
- Arsip Laporan
- Profil
Semua data dibatasi berdasarkan division.
31. Dashboard Kepala LPKA
Menu:
- Dashboard
- Menunggu Persetujuan
- Seluruh Pengajuan
- Monitoring Bagian
- Statistik
- Laporan Sistem
- Arsip Laporan
- Profil
Dashboard menampilkan ringkasan seluruh bagian.
32. Modul Berita
Super Admin dapat:
- membuat;
- edit;
- simpan draft;
- publish;
- unpublish;
- menghapus/soft-delete.
Data minimal:
- category;
- author;
- title;
- slug;
- excerpt;
- content;
- thumbnail;
- status;
- published_at.
Kategori dapat mencakup:
- Kemahasiswaan
- Prestasi
- PKM
- P2MW
- Kewirausahaan
- Alumni
- Ormawa
33. Modul Kuesioner
Kuesioner bersifat dinamis.
Super Admin dapat membuat:
- judul;
- deskripsi;
- akses;
- tanggal mulai;
- tanggal selesai;
- status;
- pertanyaan;
- pilihan jawaban.
Access type:
- PUBLIC
- AUTHENTICATED
Tipe pertanyaan:
- text
- textarea
- radio
- checkbox
- select
- rating
Sistem menyimpan response dan answer secara terstruktur.
34. Portal / Quick Links
Portal berisi link eksternal seperti:
- SIAKAD
- Tracer Study
- E-Learning
- Repository
- Website UMTAS
- SIMKATMAWA
- link lainnya
Data quick link:
- nama;
- URL;
- icon;
- deskripsi;
- urutan;
- status aktif.
Link tidak boleh di-hard-code di frontend.
35. Unduhan Publik
Unduhan hanya untuk file yang memang boleh diakses publik.
Contoh:
- Template Proposal
- Template RAB
- Formulir
- Pedoman PKM
- Pedoman P2MW
- Panduan
Unduhan publik berbeda dengan arsip laporan internal.
36. Arsip Laporan Internal
Laporan LPKA adalah internal-only.
Arsip laporan tidak boleh:
- muncul pada navbar publik;
- muncul di halaman Unduhan publik;
- memiliki direct public URL.
Hak akses:
Role	Akses
Guest	Tidak
Mahasiswa	Tidak
Kepala Bagian	Hanya bagian sendiri
Kepala LPKA	Semua bagian
Super Admin	Semua bagian


37. Jenis Arsip Laporan
Contoh:
- Laporan Tahunan
- Laporan Semester
- Laporan Triwulan
- Laporan Kegiatan
- Laporan Evaluasi
- Laporan Kuesioner
- Laporan Tracer Study
- Laporan Lainnya
Jenis laporan disimpan sebagai master data.
38. Metadata Arsip
Setiap arsip minimal menyimpan:
- report type;
- division;
- title;
- year;
- period;
- document number;
- document date;
- description;
- original filename;
- stored filename;
- file path;
- MIME type;
- file size;
- uploader;
- timestamps.
Arsip dapat difilter berdasarkan:
- tahun;
- bagian;
- jenis laporan;
- periode;
- kata kunci.
39. Laporan Sistem
Laporan Sistem berbeda dengan file Arsip Laporan.
Laporan Sistem dihasilkan dari data aplikasi.
Contoh:
- jumlah pengajuan;
- pengajuan per bulan;
- pengajuan per bagian;
- pengajuan per service type;
- jumlah approved;
- jumlah rejected;
- jumlah revision;
- jumlah completed;
- layanan terbanyak digunakan.
Filter:
- tanggal;
- bulan;
- tahun;
- bagian;
- service type;
- status.
Output target:
- dashboard;
- print;
- PDF;
- Excel.
PDF/Excel dapat menjadi fase setelah statistik dasar berfungsi.
40. Notification System
Notifikasi MVP minimal menggunakan database notification.
Notifikasi dapat dibuat saat:
- pengajuan diterima;
- pengajuan diteruskan;
- revisi diminta;
- revisi dikirim;
- pengajuan disetujui;
- pengajuan ditolak;
- pengajuan selesai.
Email dapat ditambahkan setelah MVP.
WhatsApp bukan bagian dari MVP.
41. Audit Log
Aktivitas penting harus dicatat.
Contoh:
- login;
- create submission;
- upload dokumen;
- perubahan status;
- request revision;
- approval;
- rejection;
- upload arsip;
- create/update user;
- role change;
- permission change;
- perubahan konfigurasi penting.
Audit minimal menyimpan:
- actor;
- action;
- subject;
- timestamp;
- metadata terkait.
42. Role & Permission
Role awal:
- mahasiswa
- super_admin
- kepala_bagian
- kepala_lpka
Permission contoh:
- view-submission
- create-submission
- verify-submission
- review-division-submission
- approve-head-submission
- request-revision
- reject-submission
- manage-news
- manage-questionnaires
- manage-users
- manage-services
- manage-quick-links
- manage-downloads
- upload-report-archive
- view-own-report-archive
- view-all-report-archive
- view-system-report
- manage-settings
Authorization tetap harus memeriksa ownership/division, bukan hanya role.
43. Security Requirements
43.1 IDOR Protection
User tidak boleh mendapatkan akses hanya dengan mengganti ID pada URL.
43.2 Division Isolation
Kepala Bagian tidak boleh mengakses submission atau arsip bagian lain.
43.3 Private File Access
File sensitif tidak memiliki URL publik permanen.
43.4 Guest Tracking Protection
Tracking code sulit ditebak dan membutuhkan verifikasi tambahan.
43.5 Upload Security
Validasi MIME, extension, size, dan kategori file.
43.6 Confidential Services
Data konseling memiliki authorization lebih ketat.
43.7 Privilege Escalation
User biasa tidak dapat mengubah role dan permission.
43.8 CSRF & Validation
Semua form mengikuti proteksi Laravel dan server-side validation.
43.9 Rate Limiting
Endpoint publik penting menggunakan rate limiting.
43.10 CAPTCHA
Dapat diterapkan untuk guest submission jika diperlukan.
44. Non-Functional Requirements
Performance
Gunakan:
- pagination;
- eager loading yang tepat;
- database indexes;
- optimized queries;
- lazy loading media;
- caching jika diperlukan.
Reliability
Workflow multi-step penting menggunakan database transaction.
Maintainability
Gunakan:
- Models;
- Form Requests;
- Policies;
- Actions/Services;
- Notifications;
- Events/Listeners jika bermanfaat.
Controller harus tetap tipis.
Responsive
Sistem harus nyaman digunakan di:
- desktop;
- tablet;
- smartphone.
Prioritaskan pengalaman mobile untuk mahasiswa.
45. UI/UX Direction
Desain harus terasa:
- modern;
- profesional;
- institusional;
- editorial;
- jelas;
- tidak generik;
- tidak seperti template AI/SaaS.
Public website dan dashboard boleh memiliki karakter berbeda tetapi tetap satu design system.
46. Anti AI-Slop Design Rules
Hindari:
- gradient berlebihan;
- glassmorphism;
- glow;
- floating blob;
- 3D icon;
- gradient text;
- terlalu banyak card;
- terlalu banyak pill;
- terlalu banyak rounded-3xl;
- shadow besar;
- fake metrics;
- copy marketing generik;
- ilustrasi AI generik;
- animasi berlebihan.
Prioritaskan:
- typography kuat;
- whitespace;
- grid sederhana;
- border tipis;
- radius moderat;
- foto kegiatan asli;
- satu icon family;
- table/list bila lebih cocok daripada card;
- content-first layout.
Dashboard harus operational-first.
47. Technology Stack
Backend
Laravel 13
Runtime
PHP 8.4
Database
MySQL 8+
Frontend
Blade + Livewire + Tailwind CSS
Authentication
Laravel built-in authentication
Authorization
Spatie Laravel Permission
Storage
Laravel Storage
Private storage:
- submission files;
- report archives;
- internal documents.
Testing
Pest atau test stack yang dihasilkan oleh Laravel installer.
Development
- Laravel Herd
- VS Code
- Git
- Codex
48. Entitas Data Utama
Entitas utama yang direncanakan:
- users
- divisions
- roles / permissions
- service_types
- service_requirements
- service_workflow_steps
- submissions
- submission_files
- submission_histories
- submission_comments
- submission_approvals
- post_categories
- posts
- quick_links
- downloads
- questionnaires
- questions
- question_options
- questionnaire_responses
- answers
- report_types
- report_archives
- notifications
- activity_logs
Detail hubungan mengikuti docs/ERD.md.
49. MVP Scope
Phase 1 — Foundation
- Laravel project;
- MySQL connection;
- authentication;
- roles;
- permissions;
- divisions;
- user management foundation.
Phase 2 — Service Master
- service types;
- service requirements;
- configurable workflow steps.
Phase 3 — Submission
- create submission;
- guest/authenticated submission;
- file upload;
- tracking code;
- history;
- comments;
- versioning.
Phase 4 — Workflow
- Super Admin verification;
- Kepala Bagian review;
- Kepala LPKA review;
- revision;
- approval;
- rejection;
- completion;
- notifications.
Phase 5 — Dashboards
- Mahasiswa;
- Super Admin;
- Kepala Bagian;
- Kepala LPKA.
Phase 6 — Public Website
- Beranda;
- Profil;
- Bagian;
- Layanan;
- Berita;
- Portal;
- Unduhan;
- Kontak.
Phase 7 — Questionnaire
- questionnaire builder;
- questions;
- responses;
- basic results.
Phase 8 — Archive & Reporting
- report types;
- internal report archives;
- system reporting;
- audit logs.
50. Out of Scope MVP
Tidak termasuk pada MVP:
- AI Assistant;
- WhatsApp Bot;
- native mobile app;
- SSO UMTAS;
- direct SIAKAD API integration;
- certified digital signature;
- payment gateway;
- full alumni CRM;
- advanced analytics;
- vector database;
- embeddings;
- automatic AI approval/rejection.
51. Future AI Scope
AI dikembangkan setelah MVP stabil.
Potensi fitur:
AI FAQ
Menjawab pertanyaan berdasarkan panduan dan FAQ resmi.
AI Service Recommendation
Membantu mahasiswa memilih layanan.
AI Proposal Summary
Membuat ringkasan proposal untuk reviewer.
AI Document Checker
Membantu mendeteksi kelengkapan dan inkonsistensi dokumen.
AI Archive Search
Mencari dan merangkum arsip berdasarkan hak akses user.
AI Reporting
Membantu membuat ringkasan/narasi statistik dari database.
AI hanya bersifat assistant.
AI tidak boleh menjadi pengambil keputusan resmi.
52. AI Security Rules
AI tidak boleh:
- otomatis approve;
- otomatis reject;
- membypass authorization;
- membuka data confidential;
- membuka arsip bagian lain tanpa permission;
- membuka data mahasiswa lain;
- dianggap sebagai keputusan resmi lembaga.
AI harus mengikuti role, permission, ownership, division, dan confidentiality rules yang sama dengan aplikasi utama.
53. Acceptance Criteria MVP
MVP dinyatakan berhasil jika:
1. Laravel berjalan dengan PHP 8.4.
2. MySQL terhubung.
3. Authentication berjalan.
4. Empat role tersedia.
5. Kepala Bagian menggunakan satu role + division_id.
6. Super Admin dapat mengelola master data.
7. Service type dapat dikonfigurasi.
8. Requirement dapat dikonfigurasi.
9. Workflow dapat berbeda per service type.
10. Mahasiswa dapat membuat submission.
11. Guest submission tersedia untuk layanan yang mengizinkan.
12. Tracking code berhasil dibuat.
13. File tersimpan secara private.
14. File mendukung versioning.
15. Super Admin dapat melakukan verifikasi.
16. Kepala Bagian hanya melihat division sendiri.
17. Kepala Bagian dapat request revision.
18. Kepala Bagian dapat approve/reject.
19. Workflow dapat meneruskan ke Kepala LPKA.
20. Kepala LPKA dapat approve/revision/reject.
21. Timeline tersimpan.
22. Applicant comment dan internal comment terpisah.
23. Approval record tersimpan.
24. Dashboard sesuai role.
25. Berita dapat dikelola.
26. Portal dapat dikelola.
27. Unduhan publik dapat dikelola.
28. Kuesioner dapat dibuat dan diisi.
29. Arsip laporan dapat diupload.
30. Arsip laporan tidak dapat diakses publik.
31. Kepala Bagian hanya dapat melihat arsip division sendiri.
32. Kepala LPKA dapat melihat semua arsip.
33. Super Admin dapat melihat semua arsip.
34. Statistik dasar tersedia.
35. Aktivitas penting tercatat.
36. UI responsive.
37. Authorization server-side berjalan.
38. Test utama lulus.
54. Definition of Done
Sebuah fitur dianggap selesai apabila:
- sesuai PRD;
- memiliki server-side validation;
- memiliki authorization;
- mengikuti division/ownership rules;
- memiliki test yang relevan;
- test lulus;
- UI responsive;
- mengikuti design direction;
- tidak membuka data yang tidak berhak;
- tidak menambah dependency tanpa alasan jelas;
- tidak merusak fitur yang sudah stabil.
55. Prioritas Implementasi
Urutan prioritas:
1. Authentication
2. Roles & Permissions
3. Divisions
4. Users
5. Service Types
6. Service Requirements
7. Workflow Steps
8. Submissions
9. File Upload
10. Tracking
11. Verification
12. Revision
13. Approval
14. Dashboards
15. Public Website
16. News
17. Portal
18. Downloads
19. Questionnaires
20. Report Archives
21. System Reporting
22. Audit Log
23. External Integration
24. AI
56. Kesimpulan
Sistem Informasi LPKA UMTAS adalah platform terintegrasi untuk website publik dan administrasi internal LPKA.
Fokus utama MVP adalah:
foundation → service master → submission → workflow → dashboard → public website → questionnaire → archive & reporting
Keputusan arsitektur penting:
- Kepala Bagian hanya satu role;
- perbedaan Kepala Bagian berdasarkan division_id;
- Super Admin juga berfungsi sebagai staf administrasi pada MVP;
- semua layanan menggunakan domain submission yang generik;
- workflow berbeda berdasarkan service type;
- file internal menggunakan private storage;
- laporan tahunan dan laporan bagian bersifat internal;
- AI bukan bagian MVP;
- desain harus institutional, editorial, dan menghindari generic AI/SaaS look.

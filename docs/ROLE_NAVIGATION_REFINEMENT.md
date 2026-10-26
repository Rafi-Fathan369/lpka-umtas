# Navigasi role dan kontras tab — 25 Oktober 2026

Perapian dibatasi pada navigasi Kepala Bagian, Mahasiswa, Kepala LPKA dan tab pengajuan/persuratan yang dipakai bersama. Super Admin tetap memakai navigasinya existing. Tidak ada perubahan schema, migration, seeder, data kerja, role, permission, policy, workflow, pengajuan, PDF atau approval historis. Working tree sebelumnya dipertahankan; tidak ada commit/push/merge.

## Penyebab dan perbaikan

CSS umum `.dashboard-page nav[aria-label] > a[aria-current=page]` memiliki specificity lebih tinggi daripada aturan putih pada `.submission-hub-tabs a[aria-current=page]`. Akibatnya background tab aktif biru tetapi teks juga biru. Bukan isi tab yang terhapus.

Aturan umum sekarang mengecualikan `.submission-hub-tabs`. Tab tersebut mengatur foreground putih, background navy, border gold dan keadaan hover/focus/pressed secara eksplisit dengan scope dashboard. Focus keyboard tetap terlihat, ukuran minimum sentuh dipertahankan dan transisi 200 ms mengikuti `prefers-reduced-motion`. Tab lain yang memakai gaya garis bawah tetap menggunakan aturan umum.

## Navigasi

Mahasiswa mempunyai urutan Dashboard, Layanan LPKA, Pengajuan Saya dan Prestasi Mandiri. Pengajuan Saya membuka tab applications pada katalog existing; bukan halaman/domain baru. Katalog dan pengajuan memiliki active state berbeda. Detail/draf/dokumen menandai Pengajuan Saya sebagai induknya. Bantuan AI yang sudah diizinkan dan Pengaturan Akun tetap tersedia di kelompok kedua.

Kepala Bagian/Kepala LPKA mempunyai urutan Dashboard, Pemeriksaan Pengajuan, Persuratan dan Penugasan Internal bila policy mengizinkan. Label panjang dengan istilah Workflow diganti Pemeriksaan Pengajuan. Prestasi/Agenda dan pengelolaan lain hanya muncul bila gate existing mengizinkan. Tidak ada pengecualian divisi atau role tambahan.

Arsip & Laporan dan fitur tambahan dikelompokkan menggunakan native details/summary. Kelompok kosong disembunyikan; kelompok halaman aktif terbuka agar lokasi pengguna jelas. Maksimum satu kelompok terbuka melalui native `name` serta fallback initializer existing yang diperluas untuk navigasi role. Perpindahan Livewire membuang listener lama. Semua fitur yang sebelumnya diizinkan tetap terjangkau.

Notifikasi menggunakan lonceng header dengan badge jumlah dan active state; tautan duplikat di sidebar dihilangkan. Kembali ke Website berada di footer sidebar sebagai tautan ringkas. Tautan mobile pada header tetap dipertahankan. Sidebar memakai lebar desktop 17 rem (272 px), padding/ikon/ukuran huruf konsisten, logo asli dengan proporsi tetap, scroll terpisah dan drawer mobile Flux existing. Keyboard, Escape, focus trap dan inert background tetap memakai controller existing.

## Berkas

Dibuat: `resources/views/layouts/app/reviewer-navigation.blade.php`, `resources/css/workspace-navigation.css`, `tests/Feature/Design/RoleNavigationRefinementTest.php` dan dokumentasi ini.

Diubah: CSS dashboard/admin-navigation dan import app.css; sidebar-icon; initializer admin-navigation; layout sidebar/router navigation/student-navigation; tes urutan menu/student dashboard serta tes initializer. Tes dashboard tetap memastikan area utama tidak kembali menampilkan statistik pengajuan lama, sementara tautan navigasi Pengajuan Saya diperbolehkan. Tidak ada assertion hak akses dihapus.

## Verifikasi

| Pemeriksaan | Hasil |
| --- | --- |
| SQLite: seluruh Design, Dashboards dan CorrespondenceWorkspaceTest | **PASS: 316 tes, 3.634 assertion, 82,750 detik.** |
| JavaScript | **PASS: 96 tes, nol gagal/skipped.** Termasuk drawer/focus/Escape/Livewire dan fallback satu kategori terbuka pada navigasi reviewer. |
| Pint | **PASS**, `php vendor/bin/pint --test`. |
| PHPStan | **PASS, nol error.** Scope aplikasi/config/database/routes tetap; temporary config menyertakan konfigurasi repo dan satu worker, tanpa ignore/baseline/level baru. |
| Build frontend | **PASS**, 48 modul, 8,83 detik. Heap Node 256 MB dan worker satu hanya pada proses build untuk mengatasi tekanan memori host; konfigurasi repo tidak diubah. Notice waktu plugin existing tidak menghalangi build. |
| Chrome headless | **PASS: enam skenario**, viewport tepat 1440 × 1000 dan 390 × 844. Workflow dan Persuratan menampilkan foreground `rgb(255,255,255)` di atas `rgb(22,78,128)`, kontras **8,62:1**, teks memiliki ukuran render positif. Tidak ada overflow halaman; drawer ketiga role terlihat pada lebar 390 px. |
| Reduced motion | **PASS** pada Chrome emulation: durasi link menjadi 0,00001 detik sesuai fallback `.01ms` existing, dari 200 ms pada keadaan biasa. |
| Diff dan aset | `git diff --check` serta pemeriksaan referensi aset manifest lulus. |

Tidak ada tes yang mereset database kerja; semua fixture Laravel di SQLite `:memory:`. Pemeriksaan browser memakai HTML hasil render feature tests, CSS production dan akun fixture, disajikan oleh server loopback sementara dengan profil Chrome terisolasi. State drawer/backdrop disetel seperti state Flux sesudah inisialisasi; JavaScript aplikasi tidak dijalankan pada snapshot ini. Fokus/drawer/Livewire tetap diuji oleh suite JavaScript, bukan diklaim sebagai perjalanan akun browser lengkap. Screenshot dan `browser-results.json` disimpan di `%TEMP%/lpka-role-navigation-qa`, di luar Git. Keenam screenshot diperiksa; pemeriksaan akun live, interaksi browser lengkap dan perangkat fisik tetap merupakan QA manual.

Prototipe helper screenshot awal mengukur layout Chrome pada viewport minimum 500 px meskipun ukuran tangkapan diminta 390 px, dan belum menghapus cloak Flux. Helper diperbaiki memakai CDP device metrics, memverifikasi `innerWidth` tepat, menghapus cloak serta menyetel backdrop sebelum tangkapan final. Pemeriksaan reduced-motion kemudian disesuaikan untuk menerima fallback durasi `.01ms` existing, bukan mengharuskan literal `0s`. Tidak ada perubahan kode produk untuk mengakali pemeriksaan tersebut. Hasil enam skenario final di tabel adalah yang digunakan.

Enam kasus feature baru memeriksa ketiga role, urutan menu, gate tautan, footer dan lonceng tunggal, induk halaman katalog/pengajuan/detail, satu kategori aktif, halaman akun/tanda tangan, kapabilitas dicabut dan penolakan endpoint. Artefak HTML opsional menggunakan akun fixture dan direktori TEMP di luar Git untuk inspeksi navigasi terisolasi.

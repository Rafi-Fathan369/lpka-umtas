# Kontak WhatsApp Admin — 22 Oktober 2026

Penyederhanaan ini memakai satu record existing `submission_contact_settings` dengan key `submission`. Halaman `/dashboard/pengaturan-pengajuan` berjudul **Kontak WhatsApp Admin** dan hanya menampilkan nama penerima, nomor aktif, template pesan default, serta status aktif/nonaktif. Simpan kontak dan Uji WhatsApp tetap manual. Sumber nomor dan pemilih akun dihapus; parameter API lama tersebut ditolak agar nomor tujuan tidak ambigu.

Nomor dinormalisasi ke format internasional melalui helper existing `SubmissionWhatsApp::normalize/link`. Contoh 0812 menjadi 62812. Nama, nomor dan template divalidasi di Form Request dan action; action memeriksa ulang akun aktif, verified, role Super Admin tunggal serta capability yang sudah berlaku. Tidak ada role/permission/seeder/dependency baru. Penyimpanan dan audit tetap satu transaksi; audit tidak menyalin nomor atau isi pesan. Penyimpanan berulang tidak menambah record kontak.

## Tombol publik dan privasi

Layout publik menampilkan satu tombol **Chat Admin** di kanan bawah hanya jika kontak aktif dan nomornya valid. Tombol memakai wa.me resmi, encoding URL, tab baru dan noopener/noreferrer. Pengunjung memakai template tersimpan; kontak lama tanpa template memakai pesan umum yang diminta. Pengguna login mendapat tambahan nama dan prodi yang tersedia. Nama layanan hanya ditambahkan pada halaman detail layanan publik nonrahasia, bukan layanan terakhir dalam daftar/katalog. Tidak ada NIM, email, nomor mahasiswa, nomor pengajuan, token, file atau catatan internal yang ditambahkan.

Respons publik yang dipersonalisasi memakai private/no-store dan Vary Cookie. Tombol tidak muncul di dashboard atau halaman autentikasi. Jika kontak nonaktif, tombol konfirmasi ke Admin juga tidak menghasilkan link; kontak Admin ke mahasiswa yang sudah tersedia tetap mengikuti aturan sebelumnya. Notifikasi dan keabsahan pengajuan tidak bergantung pada WhatsApp.

Tombol memiliki target sentuh 44–46px, posisi safe-area, ruang bawah halaman untuk menjaga tautan footer dapat dijangkau, hover ringan dan dukungan reduced-motion/print. Tombol disembunyikan ketika menu mobile atau dialog publik terbuka. Uji WhatsApp memakai nilai form saat ini, tidak menyimpan atau mengaktifkan kontak dan tidak mengklaim pesan terkirim.

## Pengaturan Proposal tetap tersedia

Form jalur Proposal V5 dipindahkan dari halaman kontak ke **Kelola Layanan PROP → Pengaturan**. Endpoint, action, pembatasan aktor dan validasi konfigurasi tetap digunakan; simpan jalur kembali ke layanan PROP. Tidak ada perubahan pada workflow layanan, keputusan historis, LPJ H+7 atau izin role. Tidak ada menu utama baru.

## Migrasi dan preservasi

Migrasi additive `2026_10_22_000002_simplify_admin_whatsapp_contact.php` menambahkan `default_message` nullable dan `is_active` default true pada tabel kontak existing. Default true mempertahankan perilaku nomor lama; tidak ada nomor pribadi atau record kontak baru yang di-seed.

Migrasi development berjalan setelah guard memastikan environment local, driver MySQL, host loopback, serta database konfigurasi dan SELECT DATABASE() sama-sama `lpka_umtas`. Snapshot kolom asli menunjukkan **61 tabel / 450 record lama identik** sebelum dan sesudah. Tidak ada reset, penghapusan, perubahan akun, master layanan, workflow, approval atau file unggahan. Migration bookkeeping dan cache/session runtime dikecualikan dari perbandingan bisnis.

## Pengujian

- 19 kasus feature baru: empat field sederhana, pemindahan form PROP, otorisasi role, normalisasi/satu record/idempotensi, template/status, invalid input, guest/public routes, prefill profil dan konteks detail, cache/redaksi, fallback/inactive/invalid, rollback audit dan pemeriksaan actor fresh.
- Kasus kontak V5 existing diperbarui untuk empat field baru, penolakan pemilih akun dan penonaktifan link mahasiswa/Kepala LPKA tanpa menghilangkan kontak Admin ke mahasiswa.
- Tiga kasus JavaScript baru memastikan Uji membuka nomor/pesan yang benar hanya setelah klik, menolak nilai invalid dan tidak menggandakan listener.
- Tidak ada test yang dihapus, di-skip atau dinonaktifkan. Fixture Kepala Bagian dan format dataset Pest yang keliru pada run awal diperbaiki.

| Pemeriksaan | Hasil akhir |
| --- | --- |
| Seluruh regresi Laravel/Pest, SQLite `:memory:` | LULUS: 1.313 tes, 0 gagal, 9.379 assertions; 285,693 detik. |
| Kontak WhatsApp pada MySQL terisolasi `lpka_umtas_testing` | LULUS: 19 tes, 119 assertions; 40,946 detik. Guard memeriksa database aktual sebelum RefreshDatabase. |
| JavaScript seluruh frontend | LULUS: 59 tes, 0 gagal/skip. |
| Pint `--test` | LULUS. |
| PHPStan `analyse --no-progress`, 512 MB | LULUS: 0 error, tanpa baseline/ignore baru. |
| `npm.cmd run build` | LULUS: 41 modul, 6,39 detik. Notice timing plugin tidak memblokir. |
| Migrasi lokal | LULUS: migration baru Ran pada batch 27; migrasi lain tidak diubah. |
| HTTP lokal `http://localhost:8000/` | 200; tombol tersembunyi saat tidak ada kontak aktif. |
| `git diff --check` | LULUS setelah pembaruan dokumentasi akhir. |

Pengujian database dijalankan berurutan. Log/helper sementara berada di luar Git. Build dilakukan setelah tes. Pemeriksaan langsung HTTP tidak menggantikan QA browser visual.

## File perubahan

Baru: migration tersebut; `app/Http/Middleware/PrivatePublicWhatsApp.php`; `resources/views/components/whatsapp-icon.blade.php`; `resources/views/public/whatsapp.blade.php`; `resources/views/service-master/proposal-routing-settings.blade.php`; `resources/js/whatsapp-contact.js`; `resources/css/whatsapp-contact.css`; `tests/Feature/Submissions/WhatsAppContactTest.php`; `tests/Frontend/WhatsAppContactTest.mjs`; dokumen ini.

Diubah: `SaveSubmissionSettingsAction`, `SubmissionSettingsRequest`, `SubmissionCoordinationController`, `SubmissionContactSetting`, `SubmissionWhatsApp`; `bootstrap/app.php`; layout publik; view pengaturan kontak, administrasi, tindak lanjut dan kelola layanan; entrypoint JS/CSS; `pdf-review.js` (menghapus pemilih nomor lama); `ProposalV5Test`.

## Batasan dan langkah operator

Isi nomor institusi yang disetujui melalui **Administrasi → Kontak WhatsApp Admin**, sesuaikan template, simpan dengan status Aktif, lalu gunakan Uji WhatsApp. Template berupa teks biasa; profil dan konteks layanan ditambahkan otomatis tanpa sintaks variabel. Tidak ada pengiriman server, WhatsApp API atau verifikasi kepemilikan nomor melalui API.

Browser automation tidak tersedia: inventory mengembalikan apps kosong dan browsers kosong. QA visual desktop/HP, overlap dengan CTA/footer saat zoom, fokus keyboard, menu mobile, serta pembukaan WhatsApp Web/aplikasi tetap perlu diperiksa manual. Tes rendering dan controller JavaScript tidak menggantikan pengujian perangkat nyata. Nomor institusi tidak difabrikasi.

Branch existing `qa/v1` dipertahankan bersama seluruh perubahan lama. Tidak ada commit, push atau merge otomatis.

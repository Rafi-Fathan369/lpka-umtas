# Jenis Surat dan Proposal umum — 25 Oktober 2026

Perubahan ini menambahkan pilihan jenis surat pada pengajuan internal biasa dan menyiapkan layanan Proposal yang sudah dibuat administrator. Seluruh pengajuan tetap menggunakan `submissions`, persyaratan, workflow, notifikasi, private storage, versi dokumen, pemeriksaan PDF dan otorisasi existing. Tidak ada role, permission, domain pengajuan, route, paket atau seeder baru.

## Jenis surat

Pilihan: Surat pemberitahuan, Surat peminjaman, Surat undangan, Surat permohonan, Surat rekomendasi dan Surat lainnya. Pilihan tersedia pada formulir baru, dapat diperbaiki selama draf, dan ditampilkan kembali pada detail serta daftar pengajuan. Jenis surat wajib dipilih sebelum pengajuan baru dikirim; draf boleh belum memilih.

Pengaturan **Tampilkan pilihan jenis surat pada pengajuan baru** berada pada tab Informasi di Manajemen Layanan. Pengaturan hanya berlaku untuk profil pengajuan umum INTERNAL. Controller/view tidak mendeteksi nama atau kode layanan. Admin dapat menggunakan pengaturan yang sama pada layanan surat lain tanpa membuat mesin workflow baru. Profil Kirim Surat/CORRESPONDENCE beserta klasifikasi internal dan receipt secret-nya tetap terpisah dan tidak diubah.

Migration additive `2026_10_25_000004_add_letter_type_to_generic_submissions.php` menambahkan:

- `service_types.collect_letter_type`, boolean default false.
- `submissions.requires_letter_type`, boolean default false, sebagai salinan aturan pada saat draf dibuat.
- `submissions.letter_type`, string nullable dengan enum dan validasi server.

Pengajuan lama mendapat false/null, sehingga tidak diwajibkan mengisi data baru secara retroaktif. Pergantian pengaturan layanan tidak mengubah kontrak draf/surat yang sudah dibuat. Jenis surat tidak dapat diubah setelah dikirim; salinan aturan tidak dapat diedit melalui model atau request. Action pembuatan, penyuntingan draf dan pengiriman mengulang validasi. Layanan yang tidak mengaktifkan pilihan menolak injeksi jenis surat. Validasi pilihan dilakukan sebelum menyimpan pengajuan atau berkas.

## Proposal biasa

Audit lokal menemukan layanan **Proposal, kode 123, ID 13** sudah tersedia tetapi nonaktif, tanpa persyaratan, workflow, bagian maupun pengajuan. Tidak dibuat layanan duplikat dan kode/slug/nama tetap dipertahankan.

Pengguna memilih secara eksplisit **Mahasiswa → Super Admin → Kepala LPKA**. Proposal memakai dua tahap wajib tersebut dan lingkup lembaga (`division_id` null); tidak ada penugasan Kepala Bagian atau bagian PMB pada konfigurasi akhirnya. Layanan lain tetap menggunakan workflow/bagian masing-masing.

Layanan existing diberi satu persyaratan wajib **Dokumen Proposal**, PDF maksimal 20 MB, lalu diaktifkan melalui `ChangeServiceLifecycleAction` setelah konfigurasi dinyatakan siap. Judul, deskripsi dan dokumen memakai formulir biasa. Semua tahap diwajibkan dalam konfigurasi; pengguna tidak dapat melewati pemeriksa. Perubahan berikutnya tetap melalui Manajemen Layanan. Penyesuaian jalur dilakukan saat layanan belum memiliki pengajuan atau approval; tidak ada tahap historis yang dihapus.

Keputusan akhir mengikuti perilaku pengajuan biasa: persetujuan tahap terakhir dicatat, lalu status menjadi Selesai. Dokumen dapat dikoreksi pada viewer existing; hanya Kepala LPKA yang memenuhi syarat final approver dapat memasang gambar tanda tangan/stempel. Tidak ada perluasan hak akses.

Alur khusus Proposal V5, pemilihan jalur per pengajuan, Proposal–LPJ H+7 dan endpoint historis yang sudah dihentikan tidak diaktifkan kembali. Tidak dibuat follow-up LPJ otomatis atau kewajiban retroaktif. Modul lain serta keputusan lama tetap dipertahankan.

## Penerapan lokal dan preservasi

Target diperiksa sebagai environment `local`, MySQL loopback, database aktual `lpka_umtas`. Snapshot pembanding counts/hash dan konfigurasi awal disimpan di luar Git: `%TEMP%/lpka-letter-proposal-preservation.json`. Migration baru diperiksa melalui `--pretend`, lalu hanya path migration tersebut diterapkan; tidak ada migrate:fresh, reset atau penghapusan.

Layanan Surat **SURAT / ID 12** hanya mengaktifkan pilihan jenis surat. Satu surat lama, PDF, workflow dan identitasnya tetap dipertahankan. Proposal yang masih kosong disiapkan melalui model existing, transaksi, otorisasi Super Admin aktif/terverifikasi dan audit konfigurasi existing. Eksekusi ulang mengenali konfigurasi yang sudah selesai, sehingga tidak menambahkan dokumen/workflow duplikat. Proses berhenti bila layanan ternyata sudah berubah/terpakai di luar kondisi yang diaudit.

Migration baru berstatus **Ran, batch 37**. Perbandingan akhir memastikan **68 tabel data yang dilindungi tidak berubah**, seluruh field master lama di luar perubahan yang diminta dan prefix audit lama tetap sama. Jumlah layanan tetap; hanya satu persyaratan Proposal dan dua tahap Proposal ditambahkan. Surat lama dan pengajuan PKM tetap utuh. Pengulangan setup melaporkan sudah dikonfigurasi tanpa menambah row.

## Verifikasi akhir

| Pemeriksaan | Hasil |
| --- | --- |
| SQLite: Submissions, Workflow, ServiceMaster, Correspondence dan ManagementV4 | **PASS: 342 tes, 2.544 assertion, 113,955 detik.** |
| MySQL terisolasi: LetterTypesTest | **PASS: 13 tes, 182 assertion, 37,199 detik.** Guard memeriksa environment testing, loopback, nama konfigurasi dan `SELECT DATABASE()` sama dengan `lpka_umtas_testing` sebelum menjalankan tes. |
| Pint | **PASS**, `php vendor/bin/pint --test`. |
| PHPStan | **PASS, nol error**, seluruh scope konfigurasi aplikasi. Konfigurasi sementara menyertakan konfigurasi repo tanpa perubahan level/ignore/baseline dan membatasi satu worker karena tekanan memori host yang sudah diketahui. |
| Frontend production build | **PASS**, `npm.cmd run build`, 48 modul, 8,16 detik. Notice waktu plugin existing tidak menghalangi build. |
| Git | `git diff --check` lulus; tidak ada commit, push atau merge. |

Tiga belas kasus baru mencakup keenam jenis surat, penyimpanan PDF privat, tampilan mahasiswa/Admin, penolakan akses mahasiswa lain, data kosong/tidak valid/injeksi, edit draf dan aturan yang dipertahankan saat konfigurasi layanan berubah, surat lama, imutabilitas setelah dikirim, otorisasi konfigurasi, profil yang tidak cocok dan perjalanan Proposal melalui dua/tiga tahap konfigurabel. Jalur tiga tahap hanya fixture regresi; konfigurasi lokal yang dipilih pengguna adalah **dua tahap pemeriksa, Super Admin → Kepala LPKA**.

Regresi awal lulus 341/342; satu fixture Kepala Bagian pada skenario tanpa tahap bagian tidak diberi division_id. Fixture diperbaiki dengan bagian aktif tanpa mengurangi otorisasi atau melewati tes. Hasil akhir di atas menggantikan hasil awal tersebut. Tidak ada tes dihapus/dinonaktifkan. Ini regresi terkait perubahan, bukan klaim menjalankan ulang seluruh suite proyek.

## Berkas

Dibuat: enum `SubmissionLetterType`, validator `SubmissionLetterTypes`, partial `submissions/letter-type-field.blade.php`, migration additive di atas, `tests/Feature/Submissions/LetterTypesTest.php`, dan dokumentasi ini.

Diubah: model ServiceType/Submission; action create/save draft; validasi pengiriman; Form Request pengajuan/draf/layanan; editor Informasi layanan; formulir/detail pengajuan; komponen daftar pengajuan. Perubahan sebelum tugas pada working tree dipertahankan. Tidak ada commit, push atau merge.

## QA manual

- Mahasiswa membuka Surat, memilih setiap jenis, menyimpan draf, mengubah pilihan dan mengirim PDF.
- Admin membuka daftar/detail dan memeriksa jenis surat yang sama; surat lama tetap dapat dibaca tanpa pilihan retroaktif.
- Mahasiswa membuka Proposal, mengunggah PDF; Admin → Kepala LPKA memeriksa berurutan.
- Periksa koreksi PDF, notifikasi, tampilan mobile, serta gambar tanda tangan/stempel Kepala LPKA pada PDF biasa setelah persetujuan akhir.

Pemeriksaan browser interaktif tidak diklaim. Pengujian otomatis menggunakan database terisolasi; tidak ada data pengajuan percobaan yang dibuat pada database kerja.

## Perapian halaman Persuratan

Halaman sebelumnya berjudul **Persuratan — Surat Masuk** dan hanya membaca profil CORRESPONDENCE dengan `letter_details`. Layanan Surat mahasiswa memakai pengajuan umum STANDARD dan pilihan jenis surat; karena itu surat tersebut tidak muncul pada halaman lama. Kepala Bagian/Kepala LPKA juga hanya melihat surat masuk yang memiliki disposisi aktif kepadanya. Keadaan kosong pada tangkapan layar bukan bukti surat mahasiswa hilang.

Halaman existing sekarang menjadi **Persuratan**, dengan dua tab:

- **Pengajuan Surat**, tab awal: surat mahasiswa, jenis, pemohon, status dan tahap workflow aktual. Klik judul membuka detail pengajuan existing beserta PDF. Filter pencarian, jenis, status dan Semua surat/Menunggu saya bekerja di server; Semua surat tetap mencakup surat yang sudah diteruskan atau selesai sesuai kebijakan akses.
- **Surat Masuk & Disposisi**: inbox CORRESPONDENCE existing, kategori internal, tanggal dan disposisi. Seluruh pembatasan recipient/division tetap dipertahankan. Pergantian tab tidak membawa filter/pagination dari tab sebelumnya.

Super Admin mendapat tautan **Atur layanan [nama]** ke editor layanan yang benar. Kepala Bagian/Kepala LPKA tidak mendapat kontrol pengaturan layanan. Tidak dibuat halaman pengaturan, menu utama atau mesin persuratan baru. Sidebar dan direktori Administrasi memakai route existing yang kini membuka tab utama tersebut.

`LetterRequestQuery` menerapkan `SubmissionAccessQuery` sebelum filter, mengecualikan draf dan profil lain, serta mengenali salinan aturan jenis surat pada pengajuan maupun konfigurasi layanan sekarang. Dengan demikian surat lama tanpa jenis tetap muncul selama layanan Surat mengaktifkan pilihan, dan pengajuan berjenis tetap dikenali setelah pengaturannya dinonaktifkan. Eager loading, urutan terbaru dan pagination 20 baris digunakan. Akses mahasiswa/guest/mixed-role yang dilarang tetap ditolak; filter tidak dapat memperluas cakupan divisi atau membuka surat rahasia. Tidak ada query yang memberi penerima disposisi akses tambahan.

Alur Surat tidak diubah pada perapian ini. Tahap dan keputusan mengikuti layanan yang dikonfigurasi, dan perubahan tampilan tidak menambah kewenangan ACC. Audit read-only lokal menemukan layanan Surat sudah memiliki urutan **Super Admin → Kepala LPKA**, dua pengajuan surat yang dapat dilihat Kepala LPKA, dan nol surat masuk/disposisi untuk akun tersebut. Tab utama sekarang membaca dua pengajuan itu melalui policy existing; tab inbox lama tetap kosong dengan benar. Proposal tetap melalui Super Admin → Kepala LPKA sesuai pilihan pengguna sebelumnya. Tidak ada schema, migration, data kerja, role, permission, approval atau unggahan yang diubah.

Berkas baru: `LetterRequestQuery.php`, partial `correspondence/incoming.blade.php` dan `CorrespondenceWorkspaceTest.php`. Berkas diubah: LetterController, LetterIndexRequest, halaman correspondence/index, tes inbox yang kini memilih tab incoming secara eksplisit, ekspektasi label tabel mobile dan dokumentasi ini. Semua assertion inbox, filter dan isolasi sebelumnya dipertahankan.

Verifikasi perapian:

| Pemeriksaan | Hasil |
| --- | --- |
| SQLite: pengajuan, workflow/PDF, master layanan, inbox/disposisi, ManagementV4, dashboard/mobile dan navigasi | **PASS: 404 tes, 3.312 assertion, 100,810 detik.** |
| MySQL terisolasi: CorrespondenceWorkspaceTest | **PASS: 11 tes, 72 assertion, 35,618 detik.** Database konfigurasi dan aktual diperiksa `lpka_umtas_testing` dengan guard sebelum tes. |
| Pint | **PASS**, seluruh scope `php vendor/bin/pint --test`. |
| PHPStan | **PASS, nol error**, konfigurasi aplikasi tanpa ignore/baseline tambahan; satu worker melalui konfigurasi sementara karena batas memori host. |
| Frontend build | **PASS**, 48 modul, 8,27 detik. Pengulangan memakai `NODE_OPTIONS=--max-old-space-size=256`, `RAYON_NUM_THREADS=1` dan `UV_THREADPOOL_SIZE=1` hanya pada proses build. Tidak ada perubahan konfigurasi/dependensi repo atau penghilangan aset. |
| Diff | `git diff --check` lulus. |

Sebelas kasus baru memeriksa pemisahan tab, pengajuan baru/lama dan draf, tautan konfigurasi khusus Admin, kerahasiaan dan batas divisi, antrean sesuai tahap aktual, surat yang sudah diteruskan/selesai, filter pencarian literal/pemohon/jenis/status/tanggal, pagination, reset filter ketika pindah tab, histori jenis surat setelah pengaturan dimatikan, akses guest/mahasiswa/mixed-role/capability dicabut dan validasi filter. Regresi pertama lulus 403/404; satu pemeriksaan label tab menemukan karakter ampersand yang belum ditulis sebagai HTML entity. Markup diperbaiki; hasil akhir di atas menggantikannya. Tidak ada tes dihapus atau dilewati.

Build pertama berhenti setelah transformasi modul dengan pesan `memory allocation ... failed`; host Windows mengalami tekanan memori. Build serial dengan pembatasan heap/worker di atas berhasil penuh. Notice waktu plugin existing tetap non-blocking. Hasil berhasil terakhir menggantikan build yang terhenti.

Pemeriksaan browser interaktif desktop/mobile tetap perlu dilakukan. Buka Persuratan sebagai Kepala LPKA, lihat tab utama, buka judul untuk PDF, coba Menunggu saya, dan pindah ke Surat Masuk & Disposisi. Sebagai Super Admin, gunakan Atur layanan Surat untuk masuk ke editor existing. Tidak ada commit, push atau merge.

# Relink Gateway untuk Asisten LPKA

Tanggal: 8 November 2026. Pemilik meminta pemasangan kredensial gateway yang diberikan. Integrasi ini menambah pilihan provider pada konfigurasi AI existing, tanpa mengubah fungsi chatbot publik atau cakupan analisis prestasi.

## Pengaturan

- Dashboard: **Administrasi → Pengelolaan AI** (`/dashboard/ai`).
- Provider: **Relink Gateway**.
- Base URL tetap: `https://api.relink-gateway.biz.id/v1`.
- Model: `auto`, berdasarkan uji koneksi yang berhasil pada gateway. Model ini mengikuti pemilihan gateway, bukan jaminan model vendor tertentu. ID model lain harus tersedia dan mendukung respons JSON pada akun gateway.
- API key: disimpan menggunakan encrypted cast pada konfigurasi existing. Tidak ditampilkan kembali dan tidak dimasukkan ke source code, dokumentasi, seeder, atau environment. Dokumen ini tidak memuat nilai kredensial.
- Mengosongkan kolom key mempertahankan key untuk provider yang sama. Mengganti provider aktif wajib menyertakan key baru. Key provider sebelumnya tidak diteruskan ke host lain. OpenAI tetap tersedia, dengan perilaku Responses API yang sama.

Migration menambah kolom `provider` dengan default `openai`, sehingga konfigurasi lama tetap menggunakan adapter lama. Migration telah diterapkan pada database development. Konfigurasi tersimpan kini memakai Relink, model `auto`, dan status aktif. Pengaturan environment tidak diubah.

## Batas pemrosesan

Adapter baru memakai HTTPS Chat Completions, autentikasi Bearer di server, JSON mode, `stream: false`, `store: false`, batas output existing, timeout koneksi 5 detik dan keseluruhan 45 detik. Redirect tidak diikuti dan sertifikat TLS tetap diverifikasi. Base URL tidak dapat diganti melalui payload formulir; tidak ada permintaan ke URL bebas yang dikirim pengguna. Tidak ada retry otomatis atau tool yang disediakan.

JSON mode tidak dianggap sebagai jaminan validitas. Aplikasi menolak respons terpotong, refusal, tool/function call, JSON rusak, tipe data salah, dan indeks sumber yang tidak valid. Validasi output, jumlah referensi, batas penggunaan, audit pengaturan dan log metadata existing tetap berlaku. Pesan kesalahan provider dan key tidak dipantulkan kepada pengguna.

Pertanyaan dan sumber konteks dikirim ke gateway terpilih. `store: false` merupakan parameter permintaan; kebijakan retensi internal gateway tetap bergantung pada operatornya. Key tidak dikirim sebagai isi pesan. Adapter hanya mengirim judul dan isi sumber, tanpa URL privat referensi. Chatbot tidak membuat keputusan, mengubah prestasi atau memberikan persetujuan pengajuan.

Relink mengikuti pembatasan pemrosesan eksternal yang sama dengan OpenAI: dokumen pengajuan dan teks jawaban kuesioner tetap memerlukan `AI_PRIVATE_CONTENT_ENABLED`. Pengaturan tersebut tetap nonaktif pada development. Data konseling rahasia tetap diblokir. Statistik agregat prestasi tetap mengikuti policy, kepemilikan mahasiswa, division, dan filter yang sudah ada. Tidak ada record bisnis, hak akses, role atau aturan verifikasi yang diubah.

## Inventaris perubahan

File dibuat:

- [RelinkAiProvider](../app/Integrations/Ai/RelinkAiProvider.php).
- [Migration provider](../database/migrations/2026_11_08_000001_add_provider_to_ai_configurations_table.php).
- [Tes gateway](../tests/Feature/Ai/RelinkGatewayTest.php).
- Dokumen ini.

File dimodifikasi:

- [AiConfiguration](../app/Models/AiConfiguration.php), [AiRegistry](../app/Services/Ai/AiRegistry.php), [SaveAiConfigurationRequest](../app/Http/Requests/Ai/SaveAiConfigurationRequest.php), [SaveAiConfigurationAction](../app/Actions/Ai/SaveAiConfigurationAction.php).
- [Form pengaturan](../resources/views/ai/configuration.blade.php).
- [AiAssistance](../app/Services/Ai/AiAssistance.php) dan [tes pemrosesan privat](../tests/Feature/Ai/AiAssistanceTest.php).
- [Panduan AI](AI_CHAT_SETUP.md) menautkan panduan ini.

Tidak ada seeder, permission, role, dependency, atau framework baru. Tidak ada commit atau push pada tugas ini. Pengaturan disimpan melalui action existing yang memeriksa hak administrator dan mencatat audit, menggunakan akun Super Admin aktif yang memiliki izin. Nilai key tidak dicetak pada output pemeriksaan.

## Verifikasi dan keterbatasan

- Tes gateway dan konfigurasi awal: **28 tes, 191 assertion lulus**. Seluruh tes memakai HTTP fake dan database SQLite terisolasi.
- Regresi seluruh modul AI: **130 tes, 646 assertion lulus**, sebelum penambahan tiga kasus tambahan untuk pembatasan pemrosesan privat kedua provider.
- Pemeriksaan lanjutan pembatasan dokumen privat dan teks kuesioner: **4 tes, 10 assertion lulus** pada kode final, mencakup OpenAI dan Relink.
- Pint serta `git diff --check` lulus. PHPStan pada action, request, model, registry, adapter gateway, dan service bantuan AI lulus tanpa error. Nilai key tersimpan juga diperiksa tidak muncul di diff atau file baru source code.
- Build frontend berhasil: **51 modul**. Notice optional Fontaine dan plugin timing existing tidak menghalangi build.
- Uji gateway langsung berhasil dengan HTTP 200 dan JSON yang valid; uji lewat `AiRunner` berhasil dengan satu referensi valid.
- Tanya jawab publik pada origin development `http://lpka-umtas.test` berhasil dengan dua referensi aplikasi dari lima chunk publik yang ditemukan. Uji CLI awal menggunakan origin default berbeda sehingga sumber tidak cocok dan menghasilkan `UNAVAILABLE`, tanpa permintaan generasi. Origin dipilih hanya pada proses uji berikutnya; tidak ada konfigurasi URL atau indeks sumber yang diubah.
- Tiga permintaan generasi nyata digunakan untuk pemeriksaan langsung, koneksi aplikasi, dan tanya jawab publik. Tidak ada dokumen privat, teks kuesioner atau identitas mahasiswa yang digunakan.

Asumsi: pemilihan `auto` sesuai untuk kredensial yang diberikan karena berhasil pada uji langsung. Tidak ada jaminan ketersediaan, kuota, biaya, atau model vendor di balik gateway. Mode JSON yang tidak sesuai akan menghasilkan kegagalan aman, bukan jawaban tanpa validasi. Percakapan tetap tanpa memori, pencarian publik tetap berbasis kata kunci, dan analisis prestasi memerlukan data yang sesuai filter.

Langkah berikutnya: buka tombol **Tanya LPKA** pada website. Untuk analisis prestasi gunakan **Prestasi → Dashboard Statistik → Analisis AI** dengan filter yang sesuai. Penggantian kredensial berikutnya dapat dilakukan melalui dashboard.

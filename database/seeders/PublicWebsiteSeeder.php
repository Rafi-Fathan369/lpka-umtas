<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Faq;
use App\Models\OrganizationMember;
use App\Models\Page;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PublicWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        PublicSiteSetting::firstOrCreate(['key' => 'institution'], [
            'institution_name' => 'Lembaga Pengembangan Kemahasiswaan dan Alumni',
            'short_description' => 'Layanan pengajuan, pembinaan kemahasiswaan, kewirausahaan, konseling, dan alumni Universitas Muhammadiyah Tasikmalaya.',
            'greeting_position' => 'Kepala Lembaga Pengembangan Kemahasiswaan dan Alumni (LPKA)',
            'greeting_content' => trim(file_get_contents(__DIR__.'/content/sambutan-kepala-lpka.txt')),
        ]);
        $pages = [
            'tentang-lpka' => ['Tentang LPKA', 'Lembaga Pengembangan Kemahasiswaan dan Alumni (LPKA) merupakan lembaga di Universitas Muhammadiyah Tasikmalaya. Informasi layanan dikelompokkan dalam Bagian Penalaran, Minat dan Bakat; Kewirausahaan dan Inkubator Bisnis; serta Konseling dan Alumni.'],
            'visi-misi' => ['Visi & Misi', null],
            'struktur-organisasi' => ['Struktur Organisasi', 'Struktur jabatan LPKA. Nama pejabat dan foto ditampilkan setelah informasi resmi dilengkapi.'],
            'tugas-fungsi' => ['Tugas & Fungsi', null],
            'panduan' => ['Panduan Pengajuan Layanan', "Pilih layanan dan baca persyaratan dokumennya. Mahasiswa menggunakan akun yang terdaftar. Layanan yang mengizinkan tamu menyediakan jalur pengajuan tanpa akun.\n\nSiapkan dokumen sesuai ekstensi dan batas ukuran pada setiap persyaratan. Dokumen wajib harus lengkap sebelum pengajuan dikirim.\n\nSimpan kode pelacakan setelah mengirim pengajuan tamu. Pemeriksaan status tamu memerlukan kode dan email atau NIM yang digunakan ketika mengajukan.\n\nMahasiswa dapat melihat catatan revisi pada detail pengajuan. Unggah seluruh dokumen yang diminta agar pengajuan kembali ke tahap pemeriksaan."],
        ];
        foreach ($pages as $slug => [$title, $content]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'content' => $content, 'is_active' => true]);
        }
        $head = OrganizationMember::firstOrCreate(['position' => 'Kepala LPKA'], ['parent_id' => null, 'sort_order' => 1, 'is_active' => true]);
        foreach (Division::orderBy('id')->get() as $index => $division) {
            OrganizationMember::firstOrCreate(['division_id' => $division->id, 'parent_id' => $head->getKey()], ['position' => 'Kepala Bagian '.$division->code, 'sort_order' => $index + 2, 'is_active' => true]);
        }
        foreach (['Kemahasiswaan', 'Prestasi', 'PKM', 'P2MW', 'Kewirausahaan', 'Alumni', 'Ormawa'] as $name) {
            PostCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
        foreach (['SIAKAD', 'Tracer Study', 'E-Learning', 'Repository', 'Website UMTAS'] as $order => $name) {
            QuickLink::firstOrCreate(['name' => $name], ['sort_order' => $order + 1, 'is_active' => false]);
        }
        foreach ([
            'Apakah semua layanan dapat diajukan tanpa akun?' => 'Tidak. Jalur tamu hanya tersedia pada layanan yang mengizinkan pengajuan tamu. Mahasiswa dapat masuk untuk melihat pengajuan miliknya.',
            'Bagaimana menyiapkan dokumen?' => 'Periksa dokumen wajib, jenis berkas, dan batas ukuran pada halaman layanan. Setiap layanan memiliki persyaratan sendiri.',
            'Bagaimana memeriksa status pengajuan tamu?' => 'Gunakan kode pelacakan dan email atau NIM yang sama dengan data saat pengajuan. Jangan membagikan kode tersebut kepada pihak lain.',
            'Bagaimana mengirim revisi?' => 'Mahasiswa membuka detail pengajuan dan mengunggah semua dokumen yang diminta. Versi sebelumnya tetap tersimpan.',
        ] as $question => $answer) {
            Faq::firstOrCreate(['question' => $question], ['answer' => $answer, 'sort_order' => Faq::count() + 1, 'is_active' => true]);
        }
    }
}

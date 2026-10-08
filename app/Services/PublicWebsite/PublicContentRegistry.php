<?php

namespace App\Services\PublicWebsite;

use App\Models\Division;
use App\Models\Download;
use App\Models\Faq;
use App\Models\OrganizationMember;
use App\Models\Ormawa;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PublicSiteSetting;
use App\Models\QuickLink;
use Illuminate\Database\Eloquent\Model;

class PublicContentRegistry
{
    public const SECTIONS = ['pages', 'organization', 'ormawas', 'faqs', 'news', 'categories', 'links', 'downloads', 'settings', 'divisions'];

    public function model(string $section): Model
    {
        return match ($section) {
            'pages' => new Page, 'organization' => new OrganizationMember, 'faqs' => new Faq,
            'ormawas' => new Ormawa,
            'news' => new Post, 'categories' => new PostCategory, 'links' => new QuickLink,
            'downloads' => new Download, 'settings' => new PublicSiteSetting, 'divisions' => new Division,
            default => abort(404),
        };
    }

    public function permission(string $section): string
    {
        return match ($section) {
            'news', 'categories' => 'manage-news', 'links' => 'manage-quick-links', 'downloads' => 'manage-downloads',
            'pages', 'organization', 'ormawas', 'faqs', 'settings', 'divisions' => 'manage-settings', default => abort(404),
        };
    }

    public function label(string $section): string
    {
        return match ($section) {
            'pages' => 'Halaman institusi', 'organization' => 'Data struktur (referensi)', 'ormawas' => 'ORMAWA', 'faqs' => 'FAQ', 'news' => 'Berita',
            'categories' => 'Kategori berita', 'links' => 'Portal', 'downloads' => 'Unduhan publik', 'settings' => 'Identitas & beranda', 'divisions' => 'Informasi bagian', default => abort(404),
        };
    }

    public function canCreate(string $section): bool
    {
        return ! in_array($section, ['pages', 'settings', 'divisions'], true);
    }

    /** @return array<string, array{label: string, type: string}> */
    public function fields(string $section): array
    {
        $definitions = match ($section) {
            'pages' => ['title' => ['Judul', 'text'], 'content' => ['Isi halaman', 'textarea'], 'meta_description' => ['Deskripsi pencarian', 'textarea'], 'is_active' => ['Tampil publik', 'boolean']],
            'organization' => ['name' => ['Nama (isi sesuai data resmi)', 'text'], 'position' => ['Jabatan', 'text'], 'parent_id' => ['Atasan dalam struktur', 'select'], 'division_id' => ['Bagian', 'select'], 'photo' => ['Foto resmi (JPG/PNG/WebP)', 'image'], 'photo_alt' => ['Deskripsi foto', 'text'], 'sort_order' => ['Urutan tampil', 'number'], 'is_active' => ['Aktif', 'boolean']],
            'ormawas' => ['name' => ['Nama ORMAWA', 'text'], 'abbreviation' => ['Singkatan', 'text'], 'slug' => ['Slug (otomatis saat dibuat jika kosong)', 'text'], 'category' => ['Kategori', 'select'], 'logo' => ['Logo resmi (JPG/PNG/WebP, maksimal 4 MB)', 'image'], 'logo_alt' => ['Deskripsi logo', 'text'], 'description' => ['Deskripsi', 'textarea'], 'instagram_url' => ['URL Instagram (HTTPS)', 'url'], 'sort_order' => ['Urutan tampil', 'number'], 'is_active' => ['Tampil publik', 'boolean']],
            'faqs' => ['question' => ['Pertanyaan', 'text'], 'answer' => ['Jawaban', 'textarea'], 'sort_order' => ['Urutan tampil', 'number'], 'is_active' => ['Aktif', 'boolean']],
            'categories' => ['name' => ['Nama', 'text'], 'slug' => ['Slug', 'text']],
            'news' => ['title' => ['Judul', 'text'], 'slug' => ['Slug', 'text'], 'category_id' => ['Kategori', 'select'], 'division_id' => ['Bagian terkait', 'select'], 'excerpt' => ['Ringkasan', 'textarea'], 'content' => ['Isi berita', 'textarea'], 'thumbnail' => ['Foto berita (JPG/PNG/WebP)', 'image'], 'thumbnail_alt' => ['Deskripsi foto', 'text'], 'status' => ['Status', 'select'], 'published_at' => ['Tanggal publikasi', 'datetime-local']],
            'links' => ['name' => ['Nama', 'text'], 'url' => ['Alamat portal (HTTP/HTTPS)', 'url'], 'description' => ['Deskripsi', 'textarea'], 'sort_order' => ['Urutan tampil', 'number'], 'is_active' => ['Aktif', 'boolean']],
            'downloads' => ['title' => ['Judul', 'text'], 'slug' => ['Slug', 'text'], 'description' => ['Deskripsi', 'textarea'], 'category' => ['Kategori', 'text'], 'file' => ['Dokumen untuk PUBLIK (PDF/DOCX/XLSX, maksimal 20 MB)', 'file'], 'is_active' => ['Aktif', 'boolean'], 'published_at' => ['Tanggal publikasi', 'datetime-local']],
            'settings' => ['institution_name' => ['Nama lembaga', 'text'], 'hero_title' => ['Judul sambutan beranda', 'text'], 'short_description' => ['Deskripsi singkat', 'textarea'], 'hero_image' => ['Foto utama resmi (JPG/PNG/WebP)', 'image'], 'hero_alt' => ['Deskripsi foto utama', 'text'], 'greeting_name' => ['Nama Kepala LPKA', 'text'], 'greeting_position' => ['Jabatan Kepala LPKA', 'text'], 'greeting_content' => ['Isi sambutan Kepala LPKA', 'textarea'], 'greeting_photo' => ['Foto Kepala LPKA (JPG/PNG/WebP)', 'image'], 'greeting_photo_alt' => ['Deskripsi foto Kepala LPKA', 'text'], 'greeting_is_active' => ['Tampilkan sambutan', 'boolean'], 'structure_image' => ['Gambar struktur organisasi resmi (JPG/PNG/WebP)', 'image'], 'structure_image_alt' => ['Deskripsi gambar struktur', 'text'], 'email' => ['Email resmi', 'email'], 'phone' => ['Telepon resmi', 'text'], 'address' => ['Alamat', 'textarea'], 'office_hours' => ['Jam layanan', 'text']],
            'divisions' => ['description' => ['Deskripsi publik', 'textarea'], 'duties' => ['Tugas dan fungsi publik', 'textarea']],
            default => abort(404),
        };
        $fields = [];
        foreach ($definitions as $key => [$label, $type]) {
            $fields[$key] = ['label' => $label, 'type' => $type];
        }

        return $fields;
    }

    /** @return list<string> */
    public function uploadFields(string $section): array
    {
        return array_keys(array_filter($this->fields($section), fn ($field) => in_array($field['type'], ['image', 'file'], true)));
    }
}

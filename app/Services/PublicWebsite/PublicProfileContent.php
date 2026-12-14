<?php

namespace App\Services\PublicWebsite;

class PublicProfileContent
{
    /** @return array<string, array<string, string|bool>> */
    public static function pages(): array
    {
        return [
            'tentang-lpka' => [
                'title' => 'Tentang LPKA',
                'content' => "Lembaga Pengembangan Kemahasiswaan dan Alumni (LPKA) merupakan unit di lingkungan Universitas Muhammadiyah Tasikmalaya yang bertugas mengelola kegiatan kemahasiswaan serta menjalin hubungan strategis dengan alumni.\n\nLPKA berkomitmen menciptakan ekosistem kemahasiswaan yang dinamis, berdaya saing, dan berlandaskan nilai-nilai keislaman serta keilmuan.\n\nLembaga ini juga berupaya memperkuat kontribusi alumni dalam mendukung visi dan misi universitas melalui kerja sama dan sinergi yang berkelanjutan.",
                'goals' => "Memfasilitasi kegiatan kemahasiswaan yang diakui di lingkungan UMTAS.\nMemberikan motivasi dan semangat kepada mahasiswa untuk terlibat dalam organisasi kemahasiswaan.\nMenggali potensi mahasiswa dalam ranah afektif, kognitif, dan psikomotorik.\nMembangun sinergi dengan alumni melalui organisasi dan kemitraan dunia kerja.\nMembangun dan menjaga hubungan baik dengan pihak internal maupun eksternal untuk menjaga citra dan marwah UMTAS.",
                'role_content' => "LPKA berperan dalam mengembangkan potensi mahasiswa, menjalin kemitraan dengan alumni, serta mendampingi kegiatan kemahasiswaan di tingkat universitas dan fakultas.\n\nLingkup kegiatannya mencakup pembinaan organisasi mahasiswa, pengembangan kepemimpinan, kewirausahaan, tracer study, pengembangan karier, konseling, dan pendampingan kegiatan kemahasiswaan.",
                'activities' => "Penataan dan pembinaan BEM, DPM, dan UKM.\nPendampingan program PKM dan P2MW.\nPelatihan kewirausahaan.\nPraktik inkubator bisnis.\nPengelolaan tracer study.\nKonseling mahasiswa.\nPenguatan hubungan alumni.\nLatihan Dasar Kepemimpinan.",
                'meta_description' => 'Mengenal LPKA UMTAS, tujuan lembaga, serta perannya dalam pengembangan kemahasiswaan dan alumni.',
                'is_active' => true,
            ],
            'struktur-organisasi' => [
                'title' => 'Struktur Organisasi',
                'content' => 'Kepala LPKA mengoordinasikan tiga bagian dalam pengembangan kemahasiswaan dan alumni Universitas Muhammadiyah Tasikmalaya.',
                'meta_description' => 'Pengelola LPKA UMTAS: Kepala LPKA serta Kepala Bagian PMB, KWI, dan KAL.',
                'is_active' => true,
            ],
            'tugas-fungsi' => [
                'title' => 'Tugas & Fungsi',
                'content' => 'Pembinaan kemahasiswaan, pengembangan kewirausahaan, konseling, karier, dan hubungan alumni dilaksanakan melalui koordinasi program serta evaluasi yang berkelanjutan.',
                'functions' => "Pengembangan Kemahasiswaan\nPembinaan Organisasi Mahasiswa\nPengembangan Kewirausahaan\nKonseling, Karier dan Alumni\nKoordinasi, Monitoring dan Evaluasi",
                'programs' => "Melakukan koordinasi setiap bagian minimal satu kali setiap bulan.\nMembantu menyelesaikan permasalahan yang muncul dalam pelaksanaan program.\nMemantau kegiatan kemahasiswaan yang sedang dan sudah berlangsung.\nMenyampaikan laporan kegiatan kepada Wakil Rektor III bidang Kemahasiswaan dan AIK secara periodik, empat bulan sekali.\nMemeriksa rencana kegiatan setiap bagian.\nMemberikan arahan dan masukan mengenai kegiatan bagian dan kemahasiswaan.\nMengarahkan dan membimbing rencana kegiatan organisasi dan unit kegiatan mahasiswa.\nMenyusun rencana strategis pengembangan kemahasiswaan dan alumni.\nMeminta laporan kegiatan dari bagian, organisasi mahasiswa, serta unit kegiatan mahasiswa secara berkala atau setelah kegiatan.\nMengevaluasi kegiatan yang telah berlangsung dan memberikan rekomendasi.",
                'meta_description' => 'Fungsi utama LPKA UMTAS dan program kegiatan Kepala LPKA.',
                'is_active' => true,
            ],
        ];
    }

    /** @return array<string, array{name: string, position: string, description: string}> */
    public static function members(): array
    {
        return [
            'HEAD' => ['name' => 'Ir. Muhammad Taufiq, M.Kom', 'position' => 'Kepala LPKA', 'description' => 'Mengoordinasikan kegiatan dan program LPKA, memastikan sinergi antarbagiannya, serta merancang strategi pengembangan layanan kemahasiswaan dan alumni.'],
            'PMB' => ['name' => 'Indra Gunawan, MSN., Ph.D', 'position' => 'Kepala Bagian Kreativitas Penalaran, Minat, dan Bakat Mahasiswa', 'description' => 'Mendorong kreativitas dan kegiatan ilmiah, pengembangan minat dan bakat, serta pembinaan organisasi mahasiswa.'],
            'KWI' => ['name' => 'Endah Nurmahmudah, S.Si., MM', 'position' => 'Kepala Bagian Kewirausahaan dan Inkubator Bisnis', 'description' => 'Mengelola pengembangan kewirausahaan mahasiswa, pembinaan KOPMA, serta program inkubator bisnis.'],
            'KAL' => ['name' => 'Neni Sholihat, M.Psi', 'position' => 'Kepala Bagian Karir, Alumni, dan Konseling', 'description' => 'Mengelola tracer study, komunikasi alumni, pengembangan karier, dan layanan konseling.'],
        ];
    }

    /** @return list<string> */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text ?? '') ?: []), fn (string $line): bool => $line !== ''));
    }

    /** @return list<string> */
    public static function paragraphs(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', $text ?? '') ?: []), fn (string $paragraph): bool => $paragraph !== ''));
    }
}

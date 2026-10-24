@if($publicAchievements && $publicAchievements['visible'] && $achievementPmbSlug)
<section class="public-achievements home-achievements" aria-labelledby="home-achievements-heading">
    <div class="home-section-heading"><div><p class="home-eyebrow">Capaian & apresiasi</p><h2 id="home-achievements-heading">Mahasiswa Berprestasi</h2></div><a class="home-more-link" href="{{ route('public.division', $achievementPmbSlug) }}#division-achievements">Lihat Seluruh Peringkat <span aria-hidden="true">→</span></a></div>
    <p class="public-achievement-period">{{ $publicAchievements['period'] ? 'Tahun Ajaran '.$publicAchievements['period']['name'] : 'Tahun ajaran belum ditetapkan' }}<span>Semester Ganjil & Genap</span></p>
    @if(!$publicAchievements['ready'])<div class="public-achievement-empty"><h3>Pemeringkatan belum tersedia.</h3><p>Poin ditampilkan setelah aturan tahun ajaran ini disetujui dan berlaku.</p></div>
    @elseif(!$publicAchievements['top'])<div class="public-achievement-empty"><h3>Setiap capaian memiliki tempat di sini</h3><p>Belum ada prestasi terverifikasi yang memenuhi pemeringkatan tahun ajaran aktif.</p></div>
    @else @include('public.achievements.podium') @endif
    <p class="public-achievement-footnote">Poin Internal LPKA, bukan skor resmi SIMKATMAWA.@unless($publicAchievements['names_published']) Identitas disamarkan sesuai izin publikasi.@endunless</p>
</section>
@endif

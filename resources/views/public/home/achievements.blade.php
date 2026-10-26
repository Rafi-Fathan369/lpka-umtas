@if($publicAchievements && $publicAchievements['visible'] && $achievementPmbSlug)
<section class="home-achievements home-achievement-link" aria-labelledby="home-achievements-heading">
    <div class="home-achievement-copy"><h2 id="home-achievements-heading">Mahasiswa Berprestasi</h2><p>Kenali mahasiswa UMTAS yang telah menorehkan berbagai prestasi.</p></div>
    <a class="home-more-link" href="{{ route('public.division', $achievementPmbSlug) }}#division-achievements"><span>Lihat Prestasi Mahasiswa</span><x-public-division-icon name="arrow"/></a>
</section>
@endif

@php($hasHeroPhoto = app(\App\Services\PublicWebsite\PublicMedia::class)->path($site?->hero_image) !== null)
<section class="home-hero {{ $hasHeroPhoto ? 'home-hero-with-photo' : 'home-hero-fallback' }}" aria-labelledby="hero-heading">
    @if($hasHeroPhoto)
        <img src="{{ route('public.image', ['hero', 'institution'], false) }}" alt="{{ $site->hero_alt ?: 'Dokumentasi kegiatan LPKA UMTAS' }}" width="1600" height="900" fetchpriority="high" decoding="async" class="home-hero-photo">
    @endif
    <div class="public-container home-hero-inner">
        <div class="home-hero-copy">
            <p class="home-eyebrow">Selamat Datang di LPKA UMTAS</p>
            <h1 id="hero-heading">{{ filled($site?->hero_title) ? $site->hero_title : 'Bersama Mengembangkan Potensi Mahasiswa' }}</h1>
            <p class="home-hero-description">{{ \Illuminate\Support\Str::limit(filled($site?->short_description) ? $site->short_description : 'Layanan pengajuan, pembinaan kemahasiswaan, kewirausahaan, konseling, dan alumni UMTAS.', 180) }}</p>
            <div class="home-hero-actions">
                <a href="{{ route('public.services') }}" class="home-cta home-cta-primary">Ajukan Layanan <span aria-hidden="true">→</span></a>
                <a href="{{ route('public.profile', 'tentang-lpka') }}" class="home-cta home-cta-secondary">Tentang LPKA</a>
            </div>
            <p class="home-hero-tagline">Achieving a Brighter Future</p>
        </div>
    </div>
</section>

@php
    $publishedGreeting = $site?->hasPublishedGreeting() ?? false;
    $greetingPhoto = $publishedGreeting && app(\App\Services\PublicWebsite\PublicMedia::class)->path($site->greeting_photo) !== null;
@endphp
<section id="sambutan" class="home-greeting {{ $greetingPhoto ? 'home-greeting--with-photo' : 'home-greeting--text' }}" aria-labelledby="{{ $publishedGreeting ? 'greeting-heading' : 'greeting-empty-heading' }}">
    @if($greetingPhoto)
        <figure class="home-greeting-portrait" data-greeting-reveal="portrait">
            <x-public-media :reference="$site->greeting_photo" kind="greeting" identifier="institution" :alt="$site->greeting_photo_alt ?: $site->greeting_name" width="300" height="375" class="home-greeting-photo" />
            <figcaption class="home-greeting-photo-caption" aria-hidden="true"><span></span> LPKA UMTAS</figcaption>
        </figure>
    @endif
    <div class="home-greeting-body">
        <div class="home-greeting-intro">
            <p class="home-eyebrow" data-greeting-reveal="eyebrow"><span class="home-greeting-accent" aria-hidden="true" data-greeting-reveal="line"></span>Sambutan</p>
            <h2 id="{{ $publishedGreeting ? 'greeting-heading' : 'greeting-empty-heading' }}" data-greeting-reveal="heading">Kepala LPKA <span>UMTAS</span></h2>
            @if($publishedGreeting)
                <div class="home-greeting-identity" data-greeting-reveal="identity">
                    <p class="home-greeting-name">{{ $site->greeting_name }}</p>
                    <p class="home-muted">{{ $site->greeting_position }}</p>
                </div>
            @else
                <p class="home-muted">Sambutan resmi Kepala LPKA akan ditampilkan setelah diterbitkan oleh pengelola.</p>
                <a href="{{ route('public.profile', 'tentang-lpka') }}" class="home-more-link">Tentang LPKA <span aria-hidden="true">→</span></a>
            @endif
        </div>
        @if($publishedGreeting)
            <div class="home-greeting-statement" data-greeting-reveal="statement">
                <span class="home-greeting-quote-mark" aria-hidden="true">“</span>
                <blockquote aria-label="Cuplikan sambutan resmi">
                    <p class="home-greeting-excerpt">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $site->greeting_content), 180) }}</p>
                </blockquote>
            </div>
            <div class="home-greeting-actions" data-greeting-reveal="action">
                <a href="{{ route('public.greeting') }}" class="home-greeting-readmore">Baca Selengkapnya <span class="home-greeting-button-icon"><x-public-division-icon name="arrow" /></span></a>
                <span class="home-greeting-action-rule" aria-hidden="true"></span>
            </div>
        @endif
    </div>
</section>

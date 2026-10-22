<section class="home-greeting" aria-labelledby="{{ $site?->hasPublishedGreeting() ? 'greeting-heading' : 'greeting-empty-heading' }}">
    <div class="home-greeting-intro">
        <p class="home-eyebrow">Sambutan</p>
        <h2 id="{{ $site?->hasPublishedGreeting() ? 'greeting-heading' : 'greeting-empty-heading' }}">Kepala LPKA UMTAS</h2>
        @if($site?->hasPublishedGreeting())
            <p class="home-greeting-name">{{ $site->greeting_name }}</p>
            <p class="home-muted">{{ $site->greeting_position }}</p>
        @else
            <p class="home-muted">Sambutan resmi Kepala LPKA akan ditampilkan setelah diterbitkan oleh pengelola.</p>
            <a href="{{ route('public.profile', 'tentang-lpka') }}" class="home-more-link">Tentang LPKA <span aria-hidden="true">→</span></a>
        @endif
    </div>
    @if($site?->hasPublishedGreeting())
        @if(app(\App\Services\PublicWebsite\PublicMedia::class)->path($site->greeting_photo) !== null)
            <figure class="home-greeting-portrait">
                <x-public-media :reference="$site->greeting_photo" kind="greeting" identifier="institution" :alt="$site->greeting_photo_alt ?: $site->greeting_name" width="300" height="375" class="home-greeting-photo" />
            </figure>
        @endif
        <div class="home-greeting-statement">
            <span class="home-quote-mark" aria-hidden="true">“</span>
            <p class="sr-only">Cuplikan sambutan resmi</p>
            <p class="home-greeting-excerpt">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $site->greeting_content), 200) }}</p>
            <a href="{{ route('public.greeting') }}" class="home-greeting-readmore">Selengkapnya <x-public-division-icon name="arrow" /></a>
        </div>
    @endif
</section>

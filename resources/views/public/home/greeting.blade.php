<section class="home-greeting" aria-labelledby="{{ $site?->hasPublishedGreeting() ? 'greeting-heading' : 'greeting-empty-heading' }}">
    <div class="home-greeting-intro">
        <p class="home-eyebrow">Sambutan</p>
        <h2 id="{{ $site?->hasPublishedGreeting() ? 'greeting-heading' : 'greeting-empty-heading' }}">Kepala LPKA UMTAS</h2>
        @if($site?->hasPublishedGreeting())
            <p class="home-greeting-name">{{ $site->greeting_name }}</p>
            <p class="home-muted">{{ $site->greeting_position }}</p>
            <p class="home-greeting-context">Sambutan Kepala LPKA untuk mahasiswa dan alumni Universitas Muhammadiyah Tasikmalaya.</p>
        @else
            <p class="home-muted">Sambutan resmi Kepala LPKA akan ditampilkan setelah diterbitkan oleh pengelola.</p>
            <a href="{{ route('public.profile', 'tentang-lpka') }}" class="home-more-link">Tentang LPKA <span aria-hidden="true">→</span></a>
        @endif
    </div>
    @if($site?->hasPublishedGreeting())
        @if(app(\App\Services\PublicWebsite\PublicMedia::class)->path($site->greeting_photo) !== null)
            <figure class="home-greeting-portrait">
                <x-public-media :reference="$site->greeting_photo" kind="greeting" identifier="institution" :alt="$site->greeting_photo_alt ?: $site->greeting_name" width="300" height="375" class="home-greeting-photo" />
                <figcaption>{{ $site->greeting_name }}<span>{{ $site->greeting_position }}</span></figcaption>
            </figure>
        @endif
        <div class="home-greeting-statement">
            <span class="home-quote-mark" aria-hidden="true">“</span>
            <p class="sr-only">Cuplikan sambutan resmi</p>
            <p class="home-greeting-excerpt">{{ \Illuminate\Support\Str::limit($site->greeting_content, 240) }}</p>
        </div>
        <details class="home-greeting-full">
            <summary>Sambutan selengkapnya</summary>
            <div class="home-greeting-content">{{ $site->greeting_content }}</div>
        </details>
    @endif
</section>
